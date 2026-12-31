<?php

namespace App\Console\Commands;

use App\Jobs\RunDailyJob;
use App\Models\DailyJob;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class DispatchDailyJobs extends Command
{
    protected $signature = 'daily:dispatch';

    protected $description = 'সময় হয়ে গেছে এমন দৈনিক পোস্টের কাজ কিউতে দেয় (ঢাকার সময়ে)';

    public function handle(): int
    {
        $now = now('Asia/Dhaka');
        $today = $now->toDateString();

        $jobs = DailyJob::with('site')
            ->where('enabled', true)
            ->where('run_time', '<=', $now->format('H:i'))
            ->where(fn ($q) => $q->whereNull('last_run_date')->orWhere('last_run_date', '<', $today))
            ->get();

        foreach ($jobs as $job) {
            $site = $job->site;

            if (!$site || !$site->has_cards || !$site->isUsable()) {
                continue;
            }

            // সার্ভার বন্ধ ছিল: ৩ ঘণ্টার বেশি দেরি হলে বাসি কার্ড না পাঠিয়ে আজকের জন্য বাদ
            $scheduled = Carbon::parse($today . ' ' . $job->run_time, 'Asia/Dhaka');
            if ($scheduled->diffInMinutes($now) > 180) {
                $job->update([
                    'last_run_date' => $today, 'last_status' => 'skipped', 'last_run_at' => now(),
                    'last_message' => 'নির্ধারিত সময় পার হয়ে গেছে (সার্ভার বন্ধ ছিল), আজকের জন্য বাদ।',
                ]);
                continue;
            }

            $job->update(['last_run_date' => $today, 'last_status' => 'queued', 'last_message' => null, 'progress' => null]);
            RunDailyJob::dispatch($job->id);
        }

        return self::SUCCESS;
    }
}
