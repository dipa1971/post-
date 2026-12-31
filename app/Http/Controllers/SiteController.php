<?php

namespace App\Http\Controllers;

use App\Jobs\CheckSiteFeed;
use App\Jobs\ProcessArticle;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Card;
use App\Models\Site;
use App\Services\CardRenderer;
use App\Services\FeedReader;
use App\Services\PublishException;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Support\TrialGuard;

class SiteController extends Controller
{
    // এই সাইট কি লগইন করা ব্যক্তির? না হলে ৪০৩ (নিষিদ্ধ)
    private function own(Site $site): Site
    {
        abort_unless($site->user_id === auth()->id(), 403);

        return $site;
    }

    public function index()
    {
        return redirect('/dashboard');
    }

    // ---------- নতুন সাইট ----------

    public function create()
    {
        return view('sites.create');
    }

    public function store(Request $request)
    {
        // একজন ইউজার সর্বোচ্চ কয়টা সাইট যোগ করতে পারবে (অ্যাডমিনের সীমা নেই)
        $user = auth()->user();
        $max = (int) config('newsflow.max_sites_per_user');

        if (!$user->isAdmin() && $max > 0 && $user->sites()->count() >= $max) {
            return back()->withInput()->withErrors([
                'name' => __('You can add up to :max sites.', ['max' => $max]),
            ]);
        }

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'url' => ['required', 'url:http,https', 'max:200', Rule::unique('sites', 'url')],
            'feed_url' => 'nullable|url:http,https|max:300',
        ]);

        // ফ্রি ট্রায়াল: প্রতি ইমেইল ও প্রতি ওয়েবসাইট-ডোমেইন একবার
        $trialEnds = TrialGuard::trialEndsAt($user, $data['url']);

        // ফর্মের তিনটা ঘর mass-assign হয়। বাকি সংবেদনশীল ঘর সার্ভার নিজে বসায়
        $site = new Site($data);
        $site->forceFill([
            'user_id' => $user->id,
            'site_key' => Str::random(24),
            'secret' => Str::random(40),
            'trial_ends_at' => $trialEnds,
        ])->save();

        if ($trialEnds->isFuture()) {
            return redirect('/sites/' . $site->id)
                ->with('ok', __('Site added. Your 7-day trial has started. Finish the steps below.'));
        }

        return redirect('/sites/' . $site->id)
            ->with('warn', __('Site added, but the free trial was already used by this email or website. Please contact us to get a licence.'));
    }
    // ---------- সারসংক্ষেপ ----------

      public function show(Site $site)
    {
        $this->own($site)->load('connections');

        // শুধু AI নিউজ কিনে থাকলে সারসংক্ষেপের বদলে সরাসরি AI পাতায়
        if (!$site->has_cards && $site->has_ai) {
            return redirect('/sites/' . $site->id . '/ai');
        }


        $startToday = now('Asia/Dhaka')->startOfDay()->utc();

        $stats = [
            'cards_total' => Card::where('site_id', $site->id)->count(),
            'cards_today' => Card::where('site_id', $site->id)->where('created_at', '>=', $startToday)->count(),
            'fb_sent' => $site->posts()->where('destination', 'facebook')->where('status', 'sent')->count(),
            'tg_sent' => $site->posts()->where('destination', 'telegram')->where('status', 'sent')->count(),
            'failed' => $site->posts()->where('status', 'failed')->count(),
            'retrying' => $site->posts()->where('status', 'retrying')->count(),
        ];

        $articles = $site->articles()->with('card.posts')->whereHas('card')->latest()->take(4)->get();
        $logs = $site->logs()->latest()->take(6)->get();

        return view('sites.show', compact('site', 'stats', 'articles', 'logs'));
    }

    // ---------- খবর ও কার্ড ----------

    public function cards(Request $request, Site $site)
    {
        $this->own($site);

        $status = $request->query('status', 'all');
        $query = $site->articles()->with('card.posts')->latest();

        if (in_array($status, ['carded', 'failed', 'skipped', 'baseline'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'all';
            $query->whereNotIn('status', ['baseline', 'archived']);   // "সব"-এ পুরনো খবর দেখাই না
        }

        $articles = $query->simplePaginate(24)->withQueryString();

        $counts = $site->articles()
            ->selectRaw('status, count(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        return view('sites.cards', compact('site', 'articles', 'status', 'counts'));
    }

    // ---------- লগ ----------

    public function log(Site $site)
    {
        $this->own($site);

        $logs = $site->logs()->latest()->simplePaginate(30);

        return view('sites.log', compact('site', 'logs'));
    }

    // ---------- সংযোগ ----------

    public function connections(Site $site)
    {
        $this->own($site)->load('connections');

        return view('sites.connections', compact('site'));
    }

    public function updateConnections(Request $request, Site $site, TelegramService $telegram)
    {
        $this->own($site);

        $data = $request->validate([
            'telegram_token' => 'nullable|string|max:200',
            'telegram_chat' => ['nullable', 'string', 'max:100', 'regex:/^(@[A-Za-z0-9_]{4,}|-?\d+)$/'],
        ]);

        // টিক-বাক্সে টিক না দিলে কিছুই আসে না, তাই আলাদা করে পড়ি
        $data['post_facebook'] = $request->boolean('post_facebook');
        $data['post_telegram'] = $request->boolean('post_telegram');

        // টোকেনের ঘর ফাঁকা থাকলে আগের টোকেন রেখে দিই
        if (blank($data['telegram_token'] ?? null)) {
            unset($data['telegram_token']);
        }

        $site->update($data);

        // টেলিগ্রাম চালু থাকলে সঙ্গে সঙ্গে যাচাই করে জানাই
        $warn = null;
        if ($site->post_telegram) {
            if (!$site->telegramReady()) {
                $warn = __('You turned on Telegram, but the bot token or channel name is missing.');
            } else {
                try {
                    $telegram->check($site->telegram_token, $site->telegram_chat);
                } catch (PublishException $e) {
                    $warn = ActivityLog::localize(\App\Support\Redact::secrets($e->getMessage())) . ' ' . __('(Check that the bot is an admin of the channel.)');
                } catch (\Throwable $e) {
                    $warn = __('Could not reach Telegram. Check your internet or SSL settings.');
                }
            }
        }

        $redirect = redirect('/sites/' . $site->id . '/connections')->with('ok', __('Saved.'));

        return $warn ? $redirect->with('warn', $warn) : $redirect;
    }

    // ---------- ডিজাইন ও ক্যাপশন ----------

    public function design(Site $site)
    {
        $this->own($site)->load('customDesigns');

        // নমুনা ছবি থাকলে দেখাই (php artisan cards:previews দিয়ে বানানো)
        $previews = [];
        foreach (array_keys(CardRenderer::DESIGNS) as $key) {
            if (Storage::disk('public')->exists('design-previews/' . $key . '.jpg')) {
                $previews[$key] = asset('storage/design-previews/' . $key . '.jpg');
            }
        }

        return view('sites.design', compact('site', 'previews'));
    }

    public function updateDesign(Request $request, Site $site)
    {
        $this->own($site);

        // built-in ডিজাইন + এই সাইটের নিজের ডিজাইন
        $allowed = array_merge(
            array_keys(CardRenderer::DESIGNS),
            $site->customDesigns()->pluck('id')->map(fn ($id) => 'custom_' . $id)->all()
        );

        $data = $request->validate([
            'design' => ['required', Rule::in($allowed)],
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'icon' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'card_photo_tag' => 'nullable|string|max:40',
            'caption_mode' => ['required', Rule::in(['title_hashtags', 'custom', 'none'])],
            'caption_template' => 'nullable|string|max:500',
            'hashtags' => 'nullable|string|max:200',
        ]);

        foreach (['logo' => 'logo_path', 'icon' => 'icon_path'] as $field => $column) {
            if ($request->hasFile($field)) {
                if ($site->{$column}) {
                    Storage::disk('public')->delete($site->{$column});
                }
                $data[$column] = $request->file($field)->store('logos', 'public');
            }
            unset($data[$field]);
        }

        // টিক-বাক্সে টিক না দিলে কিছুই আসে না, তাই আলাদা করে পড়ি
        $data['card_show_category'] = $request->boolean('card_show_category');
        $data['card_show_url'] = $request->boolean('card_show_url');

        $site->update($data);

        return redirect('/sites/' . $site->id . '/design')->with('ok', __('Design and caption saved.'));
    }

    // ---------- সেটিংস ----------

        public function settings(Site $site)
    {
        $this->own($site);

        // ফিডে সাম্প্রতিক খবরে যে ক্যাটাগরিগুলো দেখা গেছে (বাছাইয়ে সাহায্যের জন্য)
        $seen = $site->articles()->latest()->take(200)->get(['category', 'categories'])
            ->flatMap(fn ($a) => $a->categories ?: array_filter([$a->category]))
            ->map(fn ($c) => trim((string) $c))->filter()->unique()->take(40)->values();

        return view('sites.settings', ['site' => $site, 'seenCategories' => $seen]);
    }
    public function updateSettings(Request $request, Site $site)
    {
        $this->own($site);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'url' => ['required', 'url:http,https', 'max:200', Rule::unique('sites', 'url')->ignore($site->id)],
            'feed_url' => 'nullable|url:http,https|max:300',
            'district' => ['nullable', Rule::in(\App\Support\Districts::keys())],
            'allowed_categories' => 'nullable|string|max:2000',
        ]);

        $site->update($data);

        return redirect('/sites/' . $site->id . '/settings')->with('ok', __('Site details saved.'));
    }

    public function destroy(Site $site)
    {
        $this->own($site);

        if ($site->logo_path) {
            Storage::disk('public')->delete($site->logo_path);
        }
        $site->delete();
        session()->forget('current_site');

        return redirect('/dashboard')->with('ok', __('Site deleted.'));
    }

    public function regenerateSecret(Site $site)
    {
        $this->own($site);
        $secret = Str::random(40);
        $site->update(['secret' => $secret]);

        return back()
            ->with('ok', __('A new secret key was created. The old one will stop working.'))
            ->with('new_secret', $secret);
    }

    // ---------- কাজের বোতাম ----------

    public function checkNow(Site $site)
    {
        $this->own($site);
        CheckSiteFeed::dispatch($site->id);

        return back()->with('ok', __('The feed check was queued. Refresh the page after a few seconds.'));
    }

    // সবচেয়ে নতুন খবর নিয়ে কার্ড বানিয়ে চালু গন্তব্যগুলোতে পাঠায়
    public function testLatest(Site $site, FeedReader $reader)
    {
        $this->own($site);

        if (!$site->feed_url) {
            return back()->withErrors(['feed_url' => __('First enter the feed address in the site settings.')]);
        }

        // ব্রিজ ফাইলের ঠিকানা হলে ফিড পড়া যায় না (ব্রিজ নিজে খবর পাঠায়)।
        // তাই NewsFlow-এ আগে আসা সবচেয়ে নতুন খবরটাই আবার পাঠাই।
        if (str_contains($site->feed_url, 'newsflow-connector.php')) {
            $article = $site->articles()->where('status', '!=', 'baseline')->latest()->first();

            if (!$article) {
                return back()->withErrors(['feed_url' =>
                    __('No articles have come through the bridge yet. Publish a new article on your blog, then press "Run now" on the bridge page.')]);
            }

            $article->update(['status' => 'pending', 'skip_reason' => null]);
            ProcessArticle::dispatch($article->id);

            return back()->with('ok', __('The latest article from the bridge was queued. A card will be made and sent to the enabled destinations.'));
        }

        try {
            $items = $reader->fetch($site->feed_url);
        } catch (\Throwable $e) {
            return back()->withErrors(['feed_url' => ActivityLog::localize(\App\Support\Redact::secrets($e->getMessage()))]);
        }

        if (!$items) {
            return back()->withErrors(['feed_url' => __('The feed has no articles.')]);
        }

        $item = $items[0];

        $article = Article::updateOrCreate(
            ['site_id' => $site->id, 'guid_hash' => Article::hashFor($item['guid'])],
            Article::attributesFromItem($item, 'pending') + ['skip_reason' => null]
        );

        ProcessArticle::dispatch($article->id);

        return back()->with('ok', __('The latest article was queued. A card will be made and sent to the enabled destinations.'));
    }
}
