<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // APP_URL-এর ডোমেইন (ও সাবডোমেইন) ছাড়া অন্য Host বাতিল
        $middleware->trustHosts();

        $middleware->web(append: [
        \App\Http\Middleware\SecurityHeaders::class,
        \App\Http\Middleware\SetLocale::class,
    ]);

        // 'module:cards' / 'module:ai' নামে ব্যবহার করার জন্য
        $middleware->alias(['module' => \App\Http\Middleware\EnsureModule::class]);
        // Cloudflare tunnel একই কম্পিউটার থেকে আসে, তাই শুধু লোকালহোস্টকে বিশ্বাস করি
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // যাচাইয়ের লিংকের মেয়াদ শেষ বা লিংক বদলানো হলে "৪০৩" না দেখিয়ে সুন্দর বার্তা
        $exceptions->render(function (\Illuminate\Routing\Exceptions\InvalidSignatureException $e, $request) {
            return redirect('/login')->with('warn', __('This link is invalid or has expired. Sign in to get a new verification email.'));
        });
    })->create();
