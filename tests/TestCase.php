<?php

namespace Tests;

use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    // গুরুত্বপূর্ণ: টেস্টে আসল storage/app/public কখনো ছোঁয়া যাবে না।
    // (অ্যাকাউন্ট মোছার টেস্ট cards/{site_id} ফোল্ডার মুছে দেয়, আর টেস্টের site id আসল সাইটের id-র সাথে মিলে যায়)
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    // যাচাই-করা ইউজার বানায় (role: customer বা admin)
    protected function makeUser(string $role = 'customer', array $extra = []): User
    {
        $user = User::factory()->create($extra);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    // সাইট বানায়। ডিফল্ট: চালু, ৭ দিনের ট্রায়াল বাকি, secret = "test-secret"
    protected function makeSite(User $owner, array $extra = []): Site
    {
        $site = new Site([
            'name' => 'Test News',
            'url' => 'https://' . Str::lower(Str::random(8)) . '.example.com',
        ]);

        $site->forceFill(array_merge([
            'user_id' => $owner->id,
            'site_key' => Str::random(24),
            'secret' => 'test-secret',
            'status' => 'active',
            'trial_ends_at' => now()->addDays(7),
        ], $extra))->save();

        return $site->fresh();
    }

    // কানেক্টরের মতো সই করা POST পাঠায়
    protected function signedPost(Site $site, string $uri, array $payload, ?int $time = null, ?string $secret = null)
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);

        return $this->signedRaw($site, 'POST', $uri, $body, $time, $secret);
    }

    protected function signedRaw(Site $site, string $method, string $uri, string $body, ?int $time = null, ?string $secret = null)
    {
        $time ??= now()->timestamp;
        $sign = hash_hmac('sha256', $time . "\n" . $body, $secret ?? 'test-secret');

        return $this->call($method, $uri, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_NF_SITE' => $site->site_key,
            'HTTP_X_NF_TIME' => (string) $time,
            'HTTP_X_NF_SIGN' => $sign,
        ], $body);
    }
}
