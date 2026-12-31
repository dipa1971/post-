<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['site_id', 'article_id', 'level', 'message'];

    private const DIGITS = [
        '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
        '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
    ];

    private const DEST = ['ফেসবুক' => 'Facebook', 'টেলিগ্রাম' => 'Telegram'];

    // যেকোনো জায়গা থেকে এক লাইনে লগ লেখার সহজ পথ
    public static function record(?int $siteId, string $level, string $message, ?int $articleId = null): void
    {
        static::create([
            'site_id' => $siteId,
            'article_id' => $articleId,
            'level' => $level,
            'message' => \App\Support\Redact::secrets($message),
        ]);
    }

    public function levelLabel(): string
    {
        return [
            'info' => __('Info'),
            'warn' => __('Warning'),
            'error' => __('Error'),
        ][$this->level] ?? $this->level;
    }

    public function levelClass(): string
    {
        return ['info' => 'ok', 'warn' => 'warn', 'error' => 'bad'][$this->level] ?? '';
    }

    // দেখানোর বার্তা: বাংলায় যেমন আছে তেমন, ইংরেজি মোডে ইংরেজি অনুবাদ
    public function displayMessage(): string
    {
        if (app()->getLocale() === 'bn') {
            return $this->message;
        }

        return self::toEnglish($this->message);
    }

    private static function toEnglish(string $m): string
    {
        $exact = [
            'সাইট চালু নেই বা ট্রায়ালের মেয়াদ শেষ, তাই ফিড পড়া হয়নি।'
                => 'The feed was not read because the site is inactive or its trial has expired.',
            'কার্ড তৈরি হয়েছে, কিন্তু পোস্টের কোনো গন্তব্য চালু নেই।'
                => 'Card created, but no posting destination is enabled.',
        ];

        if (isset($exact[$m])) {
            return $exact[$m];
        }

        $n = fn ($v) => strtr($v, self::DIGITS);
        $d = fn ($v) => self::DEST[$v] ?? $v;

        $rules = [
            ['/^(.+)-এ পাঠানো হয়েছে: (.*)$/us',
                fn ($x) => 'Posted to ' . $d($x[1]) . ': ' . $x[2]],
            ['/^(.+)-এ পাঠানো যায়নি, (\S+) মিনিট পরে আবার চেষ্টা হবে: (.*)$/us',
                fn ($x) => 'Could not post to ' . $d($x[1]) . '. Will retry in ' . $n($x[2]) . ' minutes: ' . $x[3]],
            ['/^(.+)-এ পোস্ট হয়েছে, কিন্তু কমেন্টে লিংক বসেনি: (.*)$/us',
                fn ($x) => 'Posted to ' . $d($x[1]) . ', but the link could not be added as a comment: ' . $x[2]],
            ['/^(.+)-এ পাঠানো ব্যর্থ: (.*)$/us',
                fn ($x) => 'Failed to post to ' . $d($x[1]) . ': ' . $x[2]],
            ['/^ব্রিজ থেকে (\S+)টি নতুন খবর এসেছে।$/u',
                fn ($x) => 'Received ' . $n($x[1]) . ' new articles from the bridge.'],
            ['/^ব্রিজে সমস্যা: (.*)$/us',
                fn ($x) => 'Bridge error: ' . $x[1]],
            ['/^ফিড পড়া যায়নি: (.*)$/us',
                fn ($x) => 'Could not read the feed: ' . $x[1]],
            ['/^প্রথমবার ফিড পড়া হয়েছে। (\S+)টি বর্তমান খবর পুরনো ধরা হলো, এগুলোর কার্ড হবে না।$/u',
                fn ($x) => 'Feed read for the first time. ' . $n($x[1]) . ' existing articles were treated as old, so no cards will be made for them.'],
            ['/^(\S+)টি নতুন খবর পাওয়া গেছে, কার্ড তৈরি হচ্ছে।$/u',
                fn ($x) => $n($x[1]) . ' new articles found. Creating cards.'],
            ['/^বাদ গেছে \(ছবি নেই\): (.*)$/us',
                fn ($x) => 'Skipped (no image): ' . $x[1]],
            ['/^কার্ড তৈরি হয়েছে: (.*)$/us',
                fn ($x) => 'Card created: ' . $x[1]],
            ['/^এই খবর আগেই (.+)-এর জন্য নেওয়া হয়েছে, দ্বিতীয়বার পাঠানো হয়নি।$/u',
                fn ($x) => 'This article was already taken for ' . $d($x[1]) . '. Not sent a second time.'],
            ['/^কার্ড তৈরি ব্যর্থ: (.*)$/us',
                fn ($x) => 'Card creation failed: ' . $x[1]],
            ['/^কানেক্টর থেকে নতুন খবর এসেছে: (.*)$/us',
                fn ($x) => 'New article received from the connector: ' . $x[1]],
        ];

        foreach ($rules as [$regex, $make]) {
            if (preg_match($regex, $m, $x)) {
                return $make($x);
            }
        }

        return $m;
    }
}
