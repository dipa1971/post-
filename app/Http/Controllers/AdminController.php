<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\License;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // অপারেটরের প্রতিটা কাজ এখানে লেখা হয়
    private function audit(string $action, ?Site $site = null, ?string $detail = null): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'site_id' => $site?->id,
            'detail' => $detail !== null ? mb_substr($detail, 0, 500) : null,
            'ip' => request()->ip(),
        ]);
    }

    public function index()
    {
        $users = User::withCount('sites')->whereNotNull('email_verified_at')->latest()->get();
        $unverified = User::whereNull('email_verified_at')->count();
        $sites = Site::with('user')->latest()->get();

        return view('admin.index', compact('users', 'sites', 'unverified'));
    }

    public function toggle(Site $site)
    {
        $site->forceFill([
            'status' => $site->status === 'active' ? 'suspended' : 'active',
        ])->save();

        $this->audit($site->status === 'active' ? 'site_activated' : 'site_suspended', $site, $site->name);

        return back()->with('ok', __('Site status updated.'));
    }

    public function toggleModule(Request $request, Site $site)
    {
        $data = $request->validate(['module' => 'required|in:cards,ai']);

        $column = $data['module'] === 'ai' ? 'has_ai' : 'has_cards';
        $site->forceFill([$column => !$site->{$column}])->save();

        $this->audit('module_toggled', $site, $column . ' = ' . (int) $site->{$column});

        $name = $data['module'] === 'ai' ? __('AI News') : __('Social Cards');

        return back()->with('ok', $site->{$column}
            ? __(':module was turned on.', ['module' => $name])
            : __(':module was turned off.', ['module' => $name]));
    }

    // পেমেন্ট যাচাইয়ের পর লাইসেন্স দেওয়া বা মেয়াদ বাড়ানো
    public function issueLicence(Request $request, Site $site)
    {
        $data = $request->validate([
            'days' => 'required|integer|min:1|max:3650',
            'payment_note' => 'nullable|string|max:300',
        ]);

        // মেয়াদ বাকি থাকলে তার শেষ থেকে যোগ হয়, নইলে এখন থেকে
        $current = $site->validUntil();
        $from = ($current && $current->isFuture()) ? $current->copy() : now();
        $ends = $from->copy()->addDays((int) $data['days']);

        $license = License::create([
            'site_id' => $site->id,
            'license_key' => License::makeKey(),
            'days' => (int) $data['days'],
            'starts_at' => $from,
            'ends_at' => $ends,
            'payment_note' => $data['payment_note'] ?? null,
            'issued_by' => auth()->id(),
        ]);

        // রিমাইন্ডার আবার নতুন করে চলবে
        $site->forceFill([
            'licence_ends_at' => $ends,
            'reminded_3d_at' => null,
            'reminded_1d_at' => null,
        ])->save();

        $this->audit('licence_issued', $site,
            $license->license_key . ' | ' . $license->days . ' দিন | নোট: ' . ($data['payment_note'] ?? '—'));

        return back()->with('ok', __('Licence :key issued. Valid until :date.', [
            'key' => $license->license_key,
            'date' => $ends->copy()->timezone('Asia/Dhaka')->format('d/m/Y'),
        ]));
    }

    public function auditLog()
    {
        $logs = AuditLog::with('user')->latest()->paginate(50);

        return view('admin.audit', compact('logs'));
    }

    // কিউ ও ব্যর্থ কাজের মনিটর
    public function queuePage()
    {
        $pending = DB::table('jobs')->count();
        $failedCount = DB::table('failed_jobs')->count();
        $failed = DB::table('failed_jobs')->orderByDesc('id')->limit(50)->get();

        // সবচেয়ে পুরনো অপেক্ষমাণ কাজ ১৫ মিনিটের বেশি আটকে থাকলে ধরে নিই প্রসেসর বন্ধ
        $oldest = DB::table('jobs')->min('created_at');
        $stuck = $oldest !== null && now()->timestamp - (int) $oldest > 15 * 60;

        return view('admin.queue', compact('pending', 'failedCount', 'failed', 'stuck'));
    }

    public function retryJob(string $uuid)
    {
        Artisan::call('queue:retry', ['id' => [$uuid]]);
        $this->audit('job_retried', null, $uuid);

        return back()->with('ok', __('The job was queued again.'));
    }

    public function forgetJob(string $uuid)
    {
        Artisan::call('queue:forget', ['id' => $uuid]);
        $this->audit('job_deleted', null, $uuid);

        return back()->with('ok', __('The failed job was deleted.'));
    }
}
