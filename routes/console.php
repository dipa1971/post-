<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('feeds:dispatch')->everyFiveMinutes()->withoutOverlapping();

// যাচাই না করা পুরনো অ্যাকাউন্ট (৩ দিনের বেশি, সাইট নেই) প্রতিদিন মুছে ফেলা
Schedule::call(function () {
    \App\Models\User::whereNull('email_verified_at')
        ->where('created_at', '<', now()->subDays(3))
        ->whereDoesntHave('sites')
        ->delete();
})->daily();

Schedule::command('daily:dispatch')->everyMinute()->withoutOverlapping();
Schedule::command('licences:remind')->hourly();
Schedule::command('accounts:purge')->daily();

// কাজ মাঝপথে থেমে গেলে পোস্ট চিরকাল "sending" থাকে। ১৫ মিনিট পরে "failed" করি (নিজে থেকে আবার পাঠাই না)
Schedule::call(function () {
    \App\Models\Post::where('status', 'sending')->where('updated_at', '<', now()->subMinutes(15))
        ->update(['status' => 'failed', 'error' => 'The task stopped partway. Please check whether it was posted, then press "Send again".']);
})->everyTenMinutes();

// পুরনো কার্ড পরিষ্কার। হাতে: php artisan cards:cleanup (শুধু হিসাব), শেষে --force দিলে মোছে
Artisan::command('cards:cleanup {--force}', function () {
    $days = (int) config('newsflow.cleanup_days');
    if ($days < 1) {
        $this->info('NF_CLEANUP_DAYS = 0, তাই কিছু মোছা হবে না।');
        return;
    }
    $r = \App\Models\Article::cleanupOld($days, !$this->option('force'));
    $this->line(json_encode($r));
})->purpose('পুরনো কার্ড মোছে');

Schedule::command('cards:cleanup --force')->dailyAt('03:30')->withoutOverlapping(60);
