<?php

namespace App\Jobs;

use App\Models\ActivityLog;
use App\Models\Connection;
use App\Models\DailyJob;
use App\Services\CardRenderer;
use App\Services\DailyContent;
use App\Services\DailySkipped;
use App\Services\FacebookService;
use App\Services\PublishException;
use App\Services\TelegramService;
use App\Support\Redact;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class RunDailyJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;      // প্রথমবার + ৩ বার রিট্রাই
    public int $timeout = 150;

    public function __construct(public int $dailyJobId)
    {
    }

    public function backoff(): array
    {
        return config('newsflow.retry_delays');   // ১, ৫, ১৫ মিনিট
    }

    public function handle(DailyContent $content, CardRenderer $renderer, FacebookService $facebook, TelegramService $telegram): void
    {
        $job = DailyJob::with('site')->find($this->dailyJobId);
        $site = $job?->site;

        if (!$job || !$site) {
            return;
        }

        if (!$site->has_cards || !$site->isUsable()) {
            $this->finish($job, 'skipped', 'সাইট চালু নেই বা ট্রায়ালের মেয়াদ শেষ।');
            return;
        }

        $fb = $site->post_facebook
            ? Connection::where('site_id', $site->id)->where('provider', 'facebook')->where('status', 'active')->first()
            : null;
        $tg = $site->post_telegram && $site->telegramReady();

        if (!$fb && !$tg) {
            $this->finish($job, 'skipped', 'পোস্টের কোনো গন্তব্য চালু নেই।');
            return;
        }

        try {
            $built = $content->build($site, $job->type);
        } catch (DailySkipped $e) {
            $this->finish($job, 'skipped', $e->getMessage());
            return;
        } catch (\Throwable $e) {
            $this->retryOrThrow($job, $e);
        }

        $current = '';

        try {
            $out = 'daily/' . $site->id . '/' . $job->type . '-' . now('Asia/Dhaka')->format('Ymd') . '.jpg';
            $renderer->renderDaily($site, $built['card'], $out);
            $file = Storage::disk('public')->path($out);

            $done = array_values(array_filter(explode(',', (string) $job->progress)));

            if ($fb && !in_array('facebook', $done, true)) {
                $current = 'facebook';
                $facebook->postPhoto($fb->external_id, $fb->token, $file, $built['caption']);
                $done[] = 'facebook';
                $job->update(['progress' => implode(',', $done)]);
            }

            if ($tg && !in_array('telegram', $done, true)) {
                $current = 'telegram';
                $telegram->sendPhoto($site->telegram_token, $site->telegram_chat, $file, mb_substr($built['telegram'], 0, 1000));
                $done[] = 'telegram';
                $job->update(['progress' => implode(',', $done)]);
            }

            $this->finish($job, 'ok', 'পাঠানো হয়েছে।');
        } catch (PublishException $e) {
            if ($e->auth && $current === 'facebook') {
                Connection::where('site_id', $site->id)->where('provider', 'facebook')->update(['status' => 'expired']);
            }
            if (!$e->retryable) {
                $this->finish($job, 'failed', $e->getMessage());
                return;
            }
            $this->retryOrThrow($job, $e);
        } catch (\Throwable $e) {
            $this->retryOrThrow($job, $e);
        }
    }

    // সব রিট্রাই শেষ হয়ে গেলে Laravel এটা ডাকে
    public function failed(\Throwable $e): void
    {
        $job = DailyJob::find($this->dailyJobId);
        if ($job) {
            $this->finish($job, 'failed', $e->getMessage());
        }
    }

    private function retryOrThrow(DailyJob $job, \Throwable $e): never
    {
        $job->update(['last_status' => 'retrying', 'last_message' => mb_substr(Redact::secrets($e->getMessage()), 0, 400)]);

        throw $e;
    }

    private function finish(DailyJob $job, string $status, string $message): void
    {
        $message = mb_substr(Redact::secrets($message), 0, 400);

        $job->update(['last_status' => $status, 'last_message' => $message, 'last_run_at' => now()]);

        ActivityLog::record(
            $job->site_id,
            $status === 'failed' ? 'error' : ($status === 'skipped' ? 'warn' : 'info'),
            $job->bnLabel() . ': ' . $message
        );
    }
}
