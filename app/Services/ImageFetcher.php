<?php

namespace App\Services;

use App\Support\SafeUrl;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ImageFetcher
{
    /** ছবি নামিয়ে storage/public-এ রাখে এবং সেখানকার পথ ফেরত দেয় */
    public function download(string $url, int $siteId): string
    {
        $response = SafeUrl::get($url, 20, [
            'on_headers' => function ($response) {
                if ((int) $response->getHeaderLine('Content-Length') > 8 * 1024 * 1024) {
                    throw new \RuntimeException('ছবিটি ৮ MB-এর চেয়ে বড়।');
                }
            },
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('ছবি নামানো যায়নি (HTTP ' . $response->status() . ')।');
        }

        $body = $response->body();

        if (strlen($body) > 8 * 1024 * 1024) {
            throw new \RuntimeException('ছবিটি ৮ MB-এর চেয়ে বড়।');
        }

        // ফাইলের নাম বা ধরনের ওপর ভরসা না করে ছবির ভেতর দেখে ধরন চিনি
        $info = @getimagesizefromstring($body);
        $ext = match ($info['mime'] ?? '') {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };

        if (!$ext) {
            throw new \RuntimeException('ছবির ধরন সমর্থিত নয় (শুধু JPG, PNG ও WEBP)।');
        }

        $path = 'articles/' . $siteId . '/' . sha1($url) . '.' . $ext;
        Storage::disk('public')->put($path, $body);

        return $path;
    }

    /**
     * ফিডে ছবি না থাকলে খবরের পেজ থেকে মূল ছবির ঠিকানা (og:image) খুঁজে আনে।
     * না পেলে বা পেজ খুলতে না পারলে null ফেরত দেয়, কখনো ভুল ছুড়ে দেয় না।
     */
    public function findPageImage(string $articleUrl): ?string
    {
        if (!preg_match('#^https?://#i', $articleUrl)) {
            return null;
        }

        try {
            $response = SafeUrl::get($articleUrl, 15);
        } catch (\Throwable $e) {
            return null;
        }

        if (!$response->successful()) {
            return null;
        }

        // শুধু পেজের শুরুর অংশ দেখলেই যথেষ্ট, <head>-এর ভেতরেই মেটা ট্যাগ থাকে
        $html = substr($response->body(), 0, 300 * 1024);

        foreach ($this->metaCandidates($html) as $candidate) {
            $url = $this->absolute(html_entity_decode($candidate), $articleUrl);
            if ($url !== null && !preg_match('/(logo|default|placeholder|no[-_]?image|favicon|fallback|avatar|sprite)/i', (string) parse_url($url, PHP_URL_PATH))) {
                return mb_substr($url, 0, 2000);
            }
        }

        return null;
    }

    // og:image, twitter:image, image_src: এই ক্রমে ছবির ঠিকানা খোঁজা
    private function metaCandidates(string $html): array
    {
        $found = ['og:image:secure_url' => null, 'og:image' => null, 'twitter:image' => null, 'image_src' => null];

        if (preg_match_all('/<meta\b[^>]*>/i', $html, $tags)) {
            foreach ($tags[0] as $tag) {
                if (!preg_match('/\b(?:property|name)\s*=\s*["\']([^"\']+)["\']/i', $tag, $key)) {
                    continue;
                }
                $key = strtolower(trim($key[1]));
                if (array_key_exists($key, $found) && $found[$key] === null
                    && preg_match('/\bcontent\s*=\s*["\']([^"\']+)["\']/i', $tag, $content)) {
                    $found[$key] = trim($content[1]);
                }
            }
        }

        if (preg_match('/<link\b[^>]*rel\s*=\s*["\']image_src["\'][^>]*href\s*=\s*["\']([^"\']+)["\']/i', $html, $m)) {
            $found['image_src'] = trim($m[1]);
        }

        return array_values(array_filter($found));
    }

    // আপেক্ষিক ঠিকানা (/a.jpg) পূর্ণ ঠিকানায় বদলানো
    private function absolute(string $url, string $base): ?string
    {
        if ($url === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url)) {
            return null;
        }

        $p = parse_url($base);
        if (empty($p['host'])) {
            return null;
        }
        $scheme = $p['scheme'] ?? 'https';

        if (str_starts_with($url, '//')) {
            return $scheme . ':' . $url;
        }

        return $scheme . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '') . '/' . ltrim($url, '/');
    }
}
