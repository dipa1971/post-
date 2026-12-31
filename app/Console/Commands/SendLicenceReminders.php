<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Site;
use App\Support\Bangla;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendLicenceReminders extends Command
{
    protected $signature = 'licences:remind';

    protected $description = 'মেয়াদ শেষের ৩ দিন ও ১ দিন আগে গ্রাহককে জানায়';

    public function handle(): int
    {
        $count = 0;

        // মোছার অনুরোধ দেওয়া ইউজারকে রিমাইন্ডার পাঠানো হয় না
        $sites = Site::with('user')
            ->where('status', 'active')
            ->whereHas('user', fn ($q) => $q->whereNull('deletion_requested_at'))
            ->get();

        foreach ($sites as $site) {
            $end = $site->validUntil();

            if (!$end || $end->isPast() || !$site->user) {
                continue;
            }

            $hours = now()->diffInHours($end);
            $stage = $hours <= 24 ? '1d' : ($hours <= 72 ? '3d' : null);

            if (!$stage || $site->{'reminded_' . $stage . '_at'}) {
                continue;
            }

            $when = $stage === '1d' ? 'আর ১ দিনেরও কম সময়ে' : 'আর ৩ দিনের মধ্যে';
            $kind = $site->hasLicence() ? 'লাইসেন্সের' : 'ট্রায়ালের';
            $date = Bangla::dateTime($end);

            $text = "প্রিয় {$site->user->name},\n\n"
                . "আপনার \"{$site->name}\" সাইটের {$kind} মেয়াদ {$when} শেষ হবে ({$date})।\n"
                . "মেয়াদ শেষ হলে কার্ড তৈরি ও পোস্ট বন্ধ হয়ে যাবে। তবে আপনার সব তথ্য সংরক্ষিত থাকবে।\n"
                . "নবায়নের জন্য আমাদের সাথে যোগাযোগ করুন।\n\nNewsFlow";

            try {
                Mail::raw($text, fn ($m) => $m->to($site->user->email)
                    ->subject('NewsFlow: ' . $site->name . ' সাইটের মেয়াদ শেষ হতে চলেছে'));
            } catch (\Throwable $e) {
                Log::warning('Licence reminder mail failed: ' . $e->getMessage());
            }

            ActivityLog::record($site->id, 'warn', "{$kind} মেয়াদ {$when} শেষ হবে ({$date})। নবায়ন করুন।");

            $site->forceFill([
                'reminded_1d_at' => $stage === '1d' ? now() : $site->reminded_1d_at,
                'reminded_3d_at' => $site->reminded_3d_at ?? now(),
            ])->save();

            $count++;
        }

        $this->info($count . 'টি রিমাইন্ডার পাঠানো হয়েছে।');

        return self::SUCCESS;
    }
}
