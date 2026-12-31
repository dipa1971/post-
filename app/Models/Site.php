<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Site extends Model
{
    protected $fillable = [
        'name', 'url', 'feed_url', 'district', 'logo_path', 'icon_path',
        'hashtags', 'design', 'site_key', 'secret',
        'last_checked_at', 'baseline_done_at', 'last_error',
        'caption_mode', 'caption_template', 'post_facebook', 'post_telegram',
        'telegram_token', 'telegram_chat',
        'card_show_category', 'card_show_url', 'card_photo_tag',
        'card_show_category', 'card_show_url', 'card_photo_tag',
        'allowed_categories',
    ];

    protected $casts = [
        'secret' => 'encrypted',
        'telegram_token' => 'encrypted',
        'trial_ends_at' => 'datetime',
        'last_checked_at' => 'datetime',
        'baseline_done_at' => 'datetime',
        'post_facebook' => 'boolean',
        'post_telegram' => 'boolean',
        'card_show_category' => 'boolean',
        'card_show_url' => 'boolean',
        'licence_ends_at' => 'datetime',
        'reminded_3d_at' => 'datetime',
        'reminded_1d_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function articles()
    {
        return $this->hasMany(Article::class);
    }

    public function logs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function connections()
    {
        return $this->hasMany(Connection::class);
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function customDesigns()
    {
        return $this->hasMany(CustomDesign::class);
    }

    public function facebookConnection(): ?Connection
    {
        return $this->connections->firstWhere('provider', 'facebook');
    }

    public function telegramReady(): bool
    {
        return filled($this->telegram_token) && filled($this->telegram_chat);
    }

        // ক্যাটাগরির নাম মেলানোর জন্য: ফাঁকা ছেঁটে, ছোট হাতের অক্ষরে
    public static function normalizeCategory(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
    }

    // সেটিংসে লেখা অনুমোদিত ক্যাটাগরির তালিকা (প্রতি লাইনে একটা, বা কমা দিয়ে)
    public function allowedCategoryList(): array
    {
        $parts = preg_split('/[\r\n,،]+/u', (string) $this->allowed_categories) ?: [];
        $parts = array_map(fn ($p) => trim($p), $parts);

        return array_values(array_unique(array_filter($parts, fn ($p) => $p !== '')));
    }

    // এই খবর কি কার্ড হওয়ার যোগ্য? তালিকা খালি থাকলে সব খবরই যোগ্য।
    // খবরের যেকোনো একটি ক্যাটাগরি মিললেই চলবে।
    public function allowsCategories(array $categories): bool
    {
        $allowed = array_map([self::class, 'normalizeCategory'], $this->allowedCategoryList());

        if (!$allowed) {
            return true;
        }

        foreach ($categories as $c) {
            if (in_array(self::normalizeCategory((string) $c), $allowed, true)) {
                return true;
            }
        }

        return false;
    }

    // কার্ডে ছাপার ঠিকানা: https://www.example.com/ থেকে example.com
    public function domain(): string
    {
        $host = parse_url((string) $this->url, PHP_URL_HOST) ?: '';

        return (string) preg_replace('/^www\./i', '', $host);
    }

    public function maskedSecret(): string
    {
        return substr($this->secret, 0, 4) . str_repeat('•', 12);
    }

        public function licenses()
    {
        return $this->hasMany(License::class);
    }

    // ট্রায়াল বা লাইসেন্স, যেটার মেয়াদ পরে শেষ হয়
    public function validUntil(): ?\Illuminate\Support\Carbon
    {
        return collect([$this->trial_ends_at, $this->licence_ends_at])->filter()->max();
    }

    public function hasLicence(): bool
    {
        return $this->licence_ends_at !== null && $this->licence_ends_at->isFuture();
    }

    public function trialDaysLeft(): int
    {
        $end = $this->validUntil();

        return $end ? max(0, (int) ceil(now()->diffInDays($end, false))) : 0;
    }

    public function isUsable(): bool
    {
        $end = $this->validUntil();

        return $this->status === 'active' && $end !== null && $end->isFuture()
            && $this->user?->deletion_requested_at === null;
    }
    // Design-এর নাম দেখানোর জন্য (built-in বা নিজের)
        public function designLabel(): string
    {
        if (str_starts_with((string) $this->design, 'custom_')) {
            $c = $this->customDesigns->firstWhere('id', (int) substr($this->design, 7));

            return $c ? $c->name . ' ' . __('(custom)') : __('Design deleted');
        }

        return \App\Services\CardRenderer::designName((string) $this->design);
    }

    // শুরুর ধাপের চেকলিস্ট (Overview পাতায় দেখানো হয়)
    public function checklist(): array
    {
        $fb = $this->facebookConnection();
        $base = '/sites/' . $this->id;

        return [
            [
                'title' => __('Add your feed URL'),
                'done' => filled($this->feed_url),
                'href' => $base . '/settings',
                'action' => __('Add URL'),
            ],
            [
                'title' => __('Connect a Facebook Page'),
                'done' => $fb && $fb->status === 'active',
                'href' => $base . '/connections',
                'action' => __('Connect'),
            ],
            [
                'title' => __('Connect a Telegram channel (optional)'),
                'done' => $this->telegramReady(),
                'href' => $base . '/connections',
                'action' => __('Connect'),
                'optional' => true,
            ],
            [
                'title' => __('Send your first card as a test'),
                'done' => $this->posts()->where('status', 'sent')->exists(),
                'test' => true,
            ],
        ];
    }

    public function dailyJobs()
{
    return $this->hasMany(DailyJob::class);
}
}
