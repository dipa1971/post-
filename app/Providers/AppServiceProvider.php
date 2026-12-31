<?php

namespace App\Providers;

use App\Models\Site;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // ইমেইলের লিংক সবসময় APP_URL থেকে হবে, রিকোয়েস্টের Host থেকে নয়
        if (!$this->app->environment('local')) {
            \Illuminate\Support\Facades\URL::forceRootUrl((string) config('app.url'));
        }

        // উপরের মেনুর জন্য: এখন কোন সাইটে আছি, আর ব্যর্থ পোস্ট কয়টি
        View::composer('layout', function ($view) {
            $user = auth()->user();

            if (!$user) {
                return;
            }

            $sites = $user->sites()->orderBy('name')->get(['id', 'name', 'has_cards', 'has_ai']);
            $current = null;

            // ঠিকানায় সাইট থাকলে (যেমন /sites/৩/cards) সেটাই বর্তমান সাইট
            $routeSite = request()->route('site');
            if ($routeSite instanceof Site && $routeSite->user_id === $user->id) {
                $current = $sites->firstWhere('id', $routeSite->id);
                session(['current_site' => $routeSite->id]);
            }

            // নইলে শেষবার যে সাইটে ছিলেন, তা; তা-ও না থাকলে প্রথম সাইট
            if (!$current) {
                $current = $sites->firstWhere('id', session('current_site')) ?? $sites->first();
            }

            $failed = $current ? $current->posts()->where('status', 'failed')->count() : 0;

            $view->with('navSites', $sites)->with('navSite', $current)->with('navFailed', $failed);
        });

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // যাচাইয়ের ইমেইলের লেখা: ভাষা অনুযায়ী বাংলা বা ইংরেজি, আর NewsFlow নামে
        VerifyEmail::toMailUsing(function ($notifiable, string $url) {
            return (new MailMessage)
                ->subject(__('Verify your email address'))
                ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
                ->line(__('Thanks for creating a NewsFlow account. Please confirm your email address to activate it.'))
                ->action(__('Verify email address'), $url)
                ->line(__('This link is valid for :minutes minutes.', ['minutes' => (int) config('auth.verification.expire', 60)]))
                ->line(__('If you did not create an account, you can safely ignore this email.'));
        });
    }
}
