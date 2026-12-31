<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Card;
use App\Models\Post;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DuplicateProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_article_pushed_twice_is_stored_once(): void
    {
        Queue::fake();
        $site = $this->makeSite($this->makeUser());
        $payload = ['url' => 'https://' . $site->domain() . '/news/42', 'title' => 'একই খবর'];

        $this->signedPost($site, '/api/v1/articles', $payload)->assertStatus(201);
        $this->signedPost($site, '/api/v1/articles', $payload)->assertStatus(409);

        $this->assertSame(1, Article::where('site_id', $site->id)->count());
    }

    public function test_guid_is_used_as_the_key_when_given(): void
    {
        Queue::fake();
        $site = $this->makeSite($this->makeUser());
        $host = $site->domain();

        $this->signedPost($site, '/api/v1/articles', ['url' => "https://$host/a", 'guid' => 'g-1', 'title' => 'ক'])->assertStatus(201);
        // লিংক আলাদা, কিন্তু GUID এক
        $this->signedPost($site, '/api/v1/articles', ['url' => "https://$host/b", 'guid' => 'g-1', 'title' => 'ক'])->assertStatus(409);

        $this->assertSame(1, Article::count());
    }

    public function test_same_url_on_two_different_sites_is_allowed(): void
    {
        $a = $this->makeSite($this->makeUser());
        $b = $this->makeSite($this->makeUser());

        foreach ([$a, $b] as $site) {
            Article::create([
                'site_id' => $site->id,
                'guid_hash' => Article::hashFor('https://shared.example/news/1'),
                'title' => 't', 'link' => 'https://shared.example/news/1', 'status' => 'pending',
            ]);
        }

        $this->assertSame(2, Article::count());
    }

    public function test_database_blocks_duplicate_article_for_same_site(): void
    {
        $site = $this->makeSite($this->makeUser());
        $row = [
            'site_id' => $site->id,
            'guid_hash' => Article::hashFor('https://x.example/1'),
            'title' => 't', 'link' => 'https://x.example/1', 'status' => 'pending',
        ];

        Article::create($row);

        $this->expectException(UniqueConstraintViolationException::class);
        Article::create($row);
    }

    public function test_same_card_is_never_posted_twice_to_same_destination(): void
    {
        $site = $this->makeSite($this->makeUser());
        $article = Article::create([
            'site_id' => $site->id, 'guid_hash' => Article::hashFor('u'),
            'title' => 't', 'link' => 'https://x.example/1', 'status' => 'carded',
        ]);
        $card = Card::create(['article_id' => $article->id, 'site_id' => $site->id, 'design' => '1', 'path' => 'cards/x.jpg']);

        $first = Post::firstOrCreate(['card_id' => $card->id, 'destination' => 'facebook'], ['site_id' => $site->id, 'status' => 'pending']);
        $second = Post::firstOrCreate(['card_id' => $card->id, 'destination' => 'facebook'], ['site_id' => $site->id, 'status' => 'pending']);

        $this->assertTrue($first->wasRecentlyCreated);
        $this->assertFalse($second->wasRecentlyCreated);
        $this->assertSame(1, Post::count());

        // অন্য গন্তব্য (টেলিগ্রাম) আলাদা পোস্ট, সেটা ঠিক আছে
        Post::firstOrCreate(['card_id' => $card->id, 'destination' => 'telegram'], ['site_id' => $site->id, 'status' => 'pending']);
        $this->assertSame(2, Post::count());
    }

    public function test_database_blocks_duplicate_post_row(): void
    {
        $site = $this->makeSite($this->makeUser());
        $article = Article::create([
            'site_id' => $site->id, 'guid_hash' => Article::hashFor('u2'),
            'title' => 't', 'link' => 'https://x.example/2', 'status' => 'carded',
        ]);
        $card = Card::create(['article_id' => $article->id, 'site_id' => $site->id, 'design' => '1', 'path' => 'cards/y.jpg']);

        Post::create(['site_id' => $site->id, 'card_id' => $card->id, 'destination' => 'facebook', 'status' => 'pending']);

        $this->expectException(UniqueConstraintViolationException::class);
        Post::create(['site_id' => $site->id, 'card_id' => $card->id, 'destination' => 'facebook', 'status' => 'pending']);
    }
}
