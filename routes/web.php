<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomDesignController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacebookController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\DailyController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\PageController;

Route::get('/lang/{locale}', [LanguageController::class, 'switch'])->whereIn('locale', ['bn', 'en']);
Route::get('/privacy', [PageController::class, 'privacy']);
Route::get('/terms', [PageController::class, 'terms']);
Route::get('/', fn () => redirect('/dashboard'));

// শুধু যারা লগইন করেননি
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister']);
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
});

// ইমেইল যাচাই: লগইন ছাড়াই চলে (লিংক ফোনে বা অন্য ব্রাউজারেও খোলা যায়)
Route::get('/email/verify', [AuthController::class, 'verifyNotice'])->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['signed', 'throttle:20,1'])->name('verification.verify');
Route::post('/email/verify/{id}/{hash}', [AuthController::class, 'confirmEmail'])->middleware(['signed', 'throttle:20,1']);
Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:5,1')->name('verification.send');
Route::get('/forgot-password', [PasswordResetController::class, 'request']);
Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1');

// লগআউট: ইমেইল যাচাই না হলেও করা যাবে
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');

// শুধু যাঁরা লগইন করেছেন এবং ইমেইল যাচাই করেছেন
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::resource('sites', SiteController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
    Route::get('/account', [AccountController::class, 'show']);
    Route::delete('/account', [AccountController::class, 'destroy'])->middleware('throttle:5,1');
    // একটা সাইটের সব কাজের পাতা
    Route::prefix('sites/{site}')->group(function () {

        // ---------- দুই সিস্টেমেরই সাধারণ পাতা ----------
        Route::get('/log', [SiteController::class, 'log']);

        Route::get('/settings', [SiteController::class, 'settings']);
        Route::put('/settings', [SiteController::class, 'updateSettings']);

        Route::post('/regenerate-secret', [SiteController::class, 'regenerateSecret'])->middleware('throttle:10,1');

        // ---------- সিস্টেম ১: সোশ্যাল কার্ড অটোমেশন ----------
        Route::middleware('module:cards')->group(function () {
            Route::get('/cards', [SiteController::class, 'cards']);

            Route::get('/connections', [SiteController::class, 'connections']);
            Route::put('/connections', [SiteController::class, 'updateConnections']);

            Route::get('/design', [SiteController::class, 'design']);
            Route::put('/design', [SiteController::class, 'updateDesign']);

            // নিজের card design (Design Studio)
            Route::get('/designs/create', [CustomDesignController::class, 'create']);
            Route::post('/designs', [CustomDesignController::class, 'store']);
            Route::get('/designs/preview', [CustomDesignController::class, 'preview']);
            Route::get('/designs/{design}/edit', [CustomDesignController::class, 'edit']);
            Route::put('/designs/{design}', [CustomDesignController::class, 'update']);
            Route::delete('/designs/{design}', [CustomDesignController::class, 'destroy']);
            Route::get('/daily', [DailyController::class, 'index']);
            Route::put('/daily', [DailyController::class, 'update']);
            Route::post('/daily/{type}/run', [DailyController::class, 'run'])->middleware('throttle:10,1');

            Route::post('/check-now', [SiteController::class, 'checkNow'])->middleware('throttle:10,1');
            Route::post('/test-latest', [SiteController::class, 'testLatest'])->middleware('throttle:10,1');

            // ফেসবুক সংযোগ
            Route::get('/facebook/connect', [FacebookController::class, 'connect']);
            Route::get('/facebook/pages', [FacebookController::class, 'pages']);
            Route::post('/facebook/choose', [FacebookController::class, 'choose']);
            Route::post('/facebook/disconnect', [FacebookController::class, 'disconnect']);
        });

    });

    // ফেসবুক যেখানে ফেরত পাঠায় (সাইটের নম্বর এখানে থাকে না, সেশন থেকে নেওয়া হয়)
    Route::get('/facebook/callback', [FacebookController::class, 'callback']);

    // ব্যর্থ পোস্ট আবার পাঠানো
    Route::post('/posts/{post}/retry', [PostController::class, 'retry']);

    // শুধু অ্যাডমিন
    Route::middleware(EnsureAdmin::class)->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index']);
        Route::post('/sites/{site}/toggle', [AdminController::class, 'toggle']);
        Route::post('/sites/{site}/modules', [AdminController::class, 'toggleModule']);
        Route::post('/sites/{site}/licence', [AdminController::class, 'issueLicence'])->middleware('throttle:20,1');
        Route::get('/audit', [AdminController::class, 'auditLog']);
        Route::get('/queue', [AdminController::class, 'queuePage']);
        Route::post('/queue/{uuid}/retry', [AdminController::class, 'retryJob'])->whereUuid('uuid');
        Route::post('/queue/{uuid}/forget', [AdminController::class, 'forgetJob'])->whereUuid('uuid');
    });
});
