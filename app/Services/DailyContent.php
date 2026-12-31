<?php

namespace App\Services;

use App\Models\Site;
use App\Support\Bangla;
use App\Support\Districts;
use App\Support\PrayerTimes;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DailyContent
{
    // ফেরত দেয়: ['card' => কার্ডের তথ্য, 'caption' => ফেসবুক ক্যাপশন, 'telegram' => টেলিগ্রাম ক্যাপশন]
    public function build(Site $site, string $type): array
    {
        return match ($type) {
            'morning' => $this->morning($site),
            'weather' => $this->weather($site),
            'prayer' => $this->prayer($site),
            'top10' => $this->top10($site),
        };
    }

    private function morning(Site $site): array
    {
        $wishes = [
            'আজকের দিনটি আপনার জন্য সুন্দর ও সফল হোক।',
            'নতুন সকাল বয়ে আনুক আশা আর আনন্দ।',
            'সুস্থ থাকুন, ভালো থাকুন, দিনটি উপভোগ করুন।',
            'প্রতিটি সকাল নতুন সম্ভাবনার সূচনা।',
            'আপনার প্রতিটি কাজ আজ সহজ ও সুন্দর হোক।',
            'পরিবার নিয়ে ভালো থাকুন, মন ভালো রাখুন।',
            'সবার জন্য শান্তি ও শুভকামনা রইল।',
        ];
        $wish = $wishes[now('Asia/Dhaka')->dayOfYear % count($wishes)];
        $caption = trim("শুভ সকাল!\n" . $wish . "\n\n" . Bangla::date(now()) . "\n\n" . $this->tags($site));

        return $this->result(['type' => 'morning', 'title' => 'শুভ সকাল', 'text' => $wish], $caption);
    }

    private function weather(Site $site): array
    {
        $d = $this->district($site);
        $key = (string) config('newsflow.weather_key');

        $query = [
            'latitude' => $d['lat'], 'longitude' => $d['lng'],
            'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
            'daily' => 'temperature_2m_max,temperature_2m_min,precipitation_probability_max',
            'timezone' => 'Asia/Dhaka', 'forecast_days' => 1,
        ];
        if ($key !== '') {
            $query['apikey'] = $key;
        }
        $url = $key !== ''
            ? 'https://customer-api.open-meteo.com/v1/forecast'
            : 'https://api.open-meteo.com/v1/forecast';

        $res = Http::timeout(20)->retry(2, 800, throw: false)->get($url, $query);
        $j = $res->json();

        if (!$res->successful() || empty($j['current']) || empty($j['daily'])) {
            throw new \RuntimeException('আবহাওয়ার তথ্য পাওয়া যায়নি (HTTP ' . $res->status() . ')।');
        }

        $n = fn ($v) => Bangla::digits((int) round((float) $v));
        $now = $j['current'];
        $day = $j['daily'];
        $desc = $this->weatherText((int) ($now['weather_code'] ?? 0));

        $rows = [
            ['সর্বোচ্চ তাপমাত্রা', $n($day['temperature_2m_max'][0]) . '°'],
            ['সর্বনিম্ন তাপমাত্রা', $n($day['temperature_2m_min'][0]) . '°'],
            ['বৃষ্টির সম্ভাবনা', $n($day['precipitation_probability_max'][0] ?? 0) . '%'],
            ['আর্দ্রতা', $n($now['relative_humidity_2m']) . '%'],
        ];

        $caption = "আজকের আবহাওয়া — {$d['bn']}\n"
            . "এখন {$n($now['temperature_2m'])}° ও {$desc}\n"
            . "সর্বোচ্চ {$rows[0][1]}, সর্বনিম্ন {$rows[1][1]}\n"
            . "বৃষ্টির সম্ভাবনা {$rows[2][1]}, বাতাস {$n($now['wind_speed_10m'])} কিমি/ঘণ্টা\n\n"
            . $this->tags($site);

        return $this->result([
            'type' => 'weather', 'title' => 'আজকের আবহাওয়া', 'subtitle' => $d['bn'],
            'big' => $n($now['temperature_2m']) . '°', 'desc' => $desc, 'rows' => $rows,
        ], trim($caption));
    }

    private function prayer(Site $site): array
    {
        $d = $this->district($site);
        $now = now('Asia/Dhaka');
        $t = PrayerTimes::times($now->year, $now->month, $now->day, $d['lat'], $d['lng']);

        $names = [
            'fajr' => 'ফজর', 'sunrise' => 'সূর্যোদয়', 'dhuhr' => 'জোহর',
            'asr' => 'আসর', 'maghrib' => 'মাগরিব', 'isha' => 'এশা',
        ];

        $rows = [];
        $lines = [];
        foreach ($names as $k => $bn) {
            $time = Bangla::digits(PrayerTimes::format($t[$k]));
            $rows[] = [$bn, $time];
            $lines[] = $bn . ': ' . $time;
        }

        $caption = "আজকের নামাজের সময়সূচি — {$d['bn']}\n" . Bangla::date($now) . "\n\n"
            . implode("\n", $lines) . "\n\n" . $this->tags($site);

        return $this->result([
            'type' => 'prayer', 'title' => 'নামাজের সময়সূচি', 'subtitle' => $d['bn'], 'rows' => $rows,
        ], trim($caption));
    }

    private function top10(Site $site): array
    {
        $start = now('Asia/Dhaka')->startOfDay()->utc();

        $items = $site->articles()
            ->where('status', 'carded')
            ->where('created_at', '>=', $start)
            ->latest()
            ->take(10)
            ->get();

        if ($items->count() < 3) {
            throw new DailySkipped('আজ যথেষ্ট খবর নেই (কমপক্ষে ৩টি লাগে), তাই শীর্ষ ১০ বাদ।');
        }

        $titles = $items->map(fn ($a) => Str::limit(trim($a->title), 90))->values()->all();
        $lines = [];
        foreach ($titles as $i => $title) {
            $lines[] = Bangla::digits($i + 1) . '. ' . $title;
        }

        $caption = "আজকের শীর্ষ খবর\n" . Bangla::date(now()) . "\n\n" . implode("\n", $lines)
            . "\n\n" . ($site->domain() ?: '') . "\n" . $this->tags($site);

        return $this->result([
            'type' => 'top10', 'title' => 'আজকের শীর্ষ ১০ খবর', 'items' => $titles,
        ], trim($caption));
    }

    // ---------- সহায়ক ----------

    private function result(array $card, string $caption): array
    {
        return ['card' => $card, 'caption' => $caption, 'telegram' => $caption];
    }

    private function tags(Site $site): string
    {
        return app(CaptionBuilder::class)->hashtags($site);
    }

    private function district(Site $site): array
    {
        $d = Districts::find($site->district);

        if (!$d) {
            throw new DailySkipped('জেলা বাছাই করা নেই। দৈনিক পোস্ট পাতা থেকে জেলা বাছাই করুন।');
        }

        return $d;
    }

    private function weatherText(int $code): string
    {
        return match (true) {
            $code === 0 => 'আকাশ পরিষ্কার',
            $code === 1 => 'প্রধানত পরিষ্কার',
            $code === 2 => 'আংশিক মেঘলা',
            $code === 3 => 'মেঘলা',
            in_array($code, [45, 48], true) => 'কুয়াশা',
            $code >= 51 && $code <= 57 => 'গুঁড়ি গুঁড়ি বৃষ্টি',
            $code >= 61 && $code <= 67 => 'বৃষ্টি',
            $code >= 80 && $code <= 82 => 'পশলা বৃষ্টি',
            $code >= 95 => 'বজ্রসহ বৃষ্টি',
            default => 'মেঘলা আকাশ',
        };
    }
}
