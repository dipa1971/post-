<?php

namespace Tests\Feature;

use App\Jobs\ProcessArticle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SignedPushTest extends TestCase
{
    use RefreshDatabase;

    private function payload(string $host, string $path = '/news/1'): array
    {
        return [
            'url' => 'https://' . $host . $path,
            'title' => 'পরীক্ষামূলক খবর',
            'image_url' => 'https://' . $host . '/a.jpg',
        ];
    }

    private function siteHost($site): string
    {
        return $site->domain();
    }

    public function test_valid_signature_is_accepted_and_job_queued(): void
    {
        Queue::fake();
        $site = $this->makeSite($this->makeUser());

        $res = $this->signedPost($site, '/api/v1/articles', $this->payload($this->siteHost($site)));

        $res->assertStatus(201)->assertJson(['ok' => true]);
        $this->assertDatabaseCount('articles', 1);
        Queue::assertPushed(ProcessArticle::class);
    }

    public function test_ping_works_with_valid_signature(): void
    {
        $site = $this->makeSite($this->makeUser());

        $this->signedRaw($site, 'GET', '/api/v1/ping', '')->assertOk()->assertJson(['ok' => true]);
    }

    public function test_missing_headers_are_rejected(): void
    {
        $this->postJson('/api/v1/articles', ['title' => 'x'])->assertStatus(401);
        $this->getJson('/api/v1/ping')->assertStatus(401);
    }

    public function test_wrong_secret_is_rejected(): void
    {
        Queue::fake();
        $site = $this->makeSite($this->makeUser());

        $this->signedPost($site, '/api/v1/articles', $this->payload($this->siteHost($site)), null, 'wrong-secret')
            ->assertStatus(401);

        $this->assertDatabaseCount('articles', 0);
    }

    public function test_altered_body_is_rejected(): void
    {
        Queue::fake();
        $site = $this->makeSite($this->makeUser());
        $host = $this->siteHost($site);

        $time = now()->timestamp;
        $signedBody = json_encode($this->payload($host));
        $sign = hash_hmac('sha256', $time . "\n" . $signedBody, 'test-secret');

        // সই হয়েছিল এক বডির, পাঠানো হলো অন্য বডি
        $tampered = json_encode(array_merge($this->payload($host), ['title' => 'বদলে দেওয়া শিরোনাম']));

        $this->call('POST', '/api/v1/articles', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_NF_SITE' => $site->site_key,
            'HTTP_X_NF_TIME' => (string) $time,
            'HTTP_X_NF_SIGN' => $sign,
        ], $tampered)->assertStatus(401);

        $this->assertDatabaseCount('articles', 0);
    }

    public function test_request_older_than_five_minutes_is_rejected(): void
    {
        Queue::fake();
        $site = $this->makeSite($this->makeUser());

        $old = now()->subMinutes(6)->timestamp;

        $this->signedPost($site, '/api/v1/articles', $this->payload($this->siteHost($site)), $old)
            ->assertStatus(401);

        $this->assertDatabaseCount('articles', 0);
    }

    public function test_unknown_site_key_is_rejected(): void
    {
        $site = $this->makeSite($this->makeUser());
        $site->site_key = 'does-not-exist';

        $this->signedPost($site, '/api/v1/articles', $this->payload('x.example.com'))->assertStatus(401);
    }

    public function test_article_from_another_domain_is_rejected(): void
    {
        Queue::fake();
        $site = $this->makeSite($this->makeUser());

        $this->signedPost($site, '/api/v1/articles', $this->payload('evil.example.org'))->assertStatus(422);
        $this->assertDatabaseCount('articles', 0);
    }
}
