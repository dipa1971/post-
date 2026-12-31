<?php

namespace App\Services;

use App\Models\CustomDesign;
use App\Models\Site;
use App\Support\Bangla;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\File;

class CardRenderer
{
    // ডিজাইনের কী => নাম
    public const DESIGNS = [
        'design1' => 'ক্লাসিক ব্যান্ড',
        'design2' => 'গাঢ় ওভারলে',
        'design3' => 'পাশে রেখা',
        'design4' => 'ফ্রেমে ছবি',
        'design5' => 'উপরে শিরোনাম',
        'design6' => 'গোল লোগো (হালকা)',
        'design7' => 'গোল লোগো (গাঢ়)',
    ];

        // স্ক্রিনে দেখানোর নাম (ধ্রুবকের বাংলা নাম কার্ড তৈরির কাজে লাগে না, তাই ওটা অপরিবর্তিত)
    public static function designName(string $key): string
    {
        return [
            'design1' => __('Classic band'),
            'design2' => __('Dark overlay'),
            'design3' => __('Side line'),
            'design4' => __('Framed photo'),
            'design5' => __('Headline on top'),
            'design6' => __('Round logo (light)'),
            'design7' => __('Round logo (dark)'),
        ][$key] ?? (self::DESIGNS[$key] ?? $key);
    }

    // এই দুটো আলাদা template ফাইল নয়, "নিজের ডিজাইন"-এর template-ই নির্দিষ্ট setting দিয়ে চলে
    public const PRESETS = [
        'design6' => [
            'layout' => 'circle', 'panel_color' => '#f1f3f6', 'text_color' => '#1f3d7a',
            'lead_color' => '#c4161c', 'accent_color' => '#1f3d7a', 'meta_color' => '#44505f',
            'font_size' => 62, 'align' => 'center', 'two_tone' => true, 'accent_bar' => false,
            'show_date' => true, 'show_brand' => true,
        ],
        'design7' => [
            'layout' => 'circle', 'panel_color' => '#8f1d14', 'text_color' => '#ffffff',
            'lead_color' => '#f2b01e', 'accent_color' => '#f2b01e', 'meta_color' => '#f3d0cc',
            'font_size' => 62, 'align' => 'center', 'two_tone' => true, 'accent_bar' => false,
            'show_date' => true, 'show_brand' => true,
        ],
    ];

    // Studio-র ফন্ট তালিকা: ডিফল্ট + যেগুলোর ফাইল public/fonts/ ফোল্ডারে আছে
    public static function availableFonts(): array
    {
        $default = config('newsflow.default_font', 'noto_sans');
        $label = config('newsflow.fonts.' . $default . '.label', 'Noto Sans Bengali');
        $list = ['default' => __('Default') . ' (' . $label . ')'];

        foreach (config('newsflow.fonts', []) as $key => $font) {
            if ($key !== $default && is_file(public_path('fonts/' . $font['file']))) {
                $list[$key] = $font['label'];
            }
        }

        return $list;
    }

    // যে ফন্টের ফাইল public/fonts/-এ নেই (Studio-তে সেটা জানানোর জন্য)
    public static function missingFonts(): array
    {
        $out = [];

        foreach (config('newsflow.fonts', []) as $font) {
            if (!is_file(public_path('fonts/' . $font['file']))) {
                $out[] = $font['label'] . ' → ' . $font['file'];
            }
        }

        return $out;
    }

    /**
     * Card-এর HTML বানায়।
     * $cfg দিলে সেই setting দিয়ে "নিজের design"-এর চেহারা হয় (preview-তে কাজে লাগে)।
     * $meta = ['category' => ...] খবরের তথ্য।
     */
    public function html(Site $site, string $headline, string $photoPath, ?array $cfg = null, array $meta = []): string
    {
        $disk = Storage::disk('public');
        $design = (string) $site->design;
        $view = 'cards.design1';

        if ($cfg !== null) {
            $view = 'cards.custom';
            $cfg = array_merge(CustomDesign::defaults(), $cfg);
        } elseif (str_starts_with($design, 'custom_')) {
            $custom = CustomDesign::where('site_id', $site->id)->find((int) substr($design, 7));
            if ($custom) {
                $view = 'cards.custom';
                $cfg = $custom->cfg();
            }
        } elseif (isset(self::PRESETS[$design])) {
            $view = 'cards.custom';
            $cfg = array_merge(CustomDesign::defaults(), self::PRESETS[$design]);
        } elseif (array_key_exists($design, self::DESIGNS)) {
            $view = 'cards.' . $design;
        }

        $logo = null;
        if ($site->logo_path && $disk->exists($site->logo_path)) {
            $logo = $this->dataUri($disk->path($site->logo_path));
        }

        // গোল বাক্সের ছবি: আইকন থাকলে আইকন, না থাকলে লোগো
        $icon = $logo;
        $iconFile = ($site->logo_path && $disk->exists($site->logo_path)) ? $disk->path($site->logo_path) : null;
        if ($site->icon_path && $disk->exists($site->icon_path)) {
            $icon = $this->dataUri($disk->path($site->icon_path));
            $iconFile = $disk->path($site->icon_path);
        }
        $iconWide = $iconFile ? $this->isWide($iconFile) : false;

        $info = [
            'category' => ($site->card_show_category ?? true)
                ? (trim((string) ($meta['category'] ?? '')) ?: null) : null,
            'url' => ($site->card_show_url ?? true) ? ($site->domain() ?: null) : null,
            'tag' => trim((string) $site->card_photo_tag) ?: null,
            'initial' => mb_substr(trim((string) $site->name), 0, 1) ?: 'ন',
        ];

        $cfg = $cfg ?? CustomDesign::defaults();

        return view($view, [
            'headline' => $headline,
            'siteName' => $site->name,
            'dateText' => Bangla::date(now()),
            'photo' => $this->dataUri($disk->path($photoPath)),
            'logo' => $logo,
            'icon' => $icon,
            'iconWide' => $iconWide,
            'info' => $info,
            'font' => $this->fontCss($cfg['font'] ?? null),
            'cfg' => $cfg,
        ])->render();
    }

    /**
     * কার্ড বানিয়ে storage/app/public/$outPath-এ রাখে।
     * $photoPath ও $outPath দুটোই "public" ডিস্কের ভেতরের পথ।
     */
    public function render(Site $site, string $headline, string $photoPath, string $outPath, ?array $cfg = null, array $meta = []): void
    {
        // shared hosting-এ Chrome নেই: .env-এ CARD_RENDERER=imagick দিলে Imagick দিয়ে বানানো হয়
        if (config('newsflow.renderer') === 'imagick') {
            app(ImagickCardRenderer::class)->render($site, $headline, $photoPath, $outPath, $cfg, $meta);
            return;
        }

        $this->renderHtml($this->html($site, $headline, $photoPath, $cfg, $meta), $outPath);
    }

    // দৈনিক পোস্টের কার্ড (ছবি ছাড়া, রঙিন ব্যাকগ্রাউন্ড)
    public function renderDaily(Site $site, array $card, string $outPath): void
    {
        if (config('newsflow.renderer') === 'imagick') {
            app(ImagickCardRenderer::class)->renderDaily($site, $card, $outPath);
            return;
        }

        $disk = Storage::disk('public');
        $logo = ($site->logo_path && $disk->exists($site->logo_path))
            ? $this->dataUri($disk->path($site->logo_path)) : null;

        $html = view('cards.daily', [
            'card' => $card,
            'siteName' => $site->name,
            'dateText' => Bangla::date(now()),
            'logo' => $logo,
            'font' => $this->fontCss(null),
            'cardH' => (int) config('newsflow.daily_height'),
        ])->render();

        $this->renderHtml($html, $outPath, (int) config('newsflow.daily_height'));
    }

    /** লোগো লম্বা (চওড়া ÷ উচ্চতা ≥ ১.৪) হলে true: তখন গোলের বদলে ডিম্বাকার বক্স */
    private function isWide(string $file): bool
    {
        $info = @getimagesize($file);
        if ($info && $info[0] > 0 && $info[1] > 0) {
            return ($info[0] / $info[1]) >= 1.4;
        }
        $svg = @file_get_contents($file, false, null, 0, 4096);
        if ($svg && preg_match('/viewBox\s*=\s*["\']\s*[-\d.]+[ ,]+[-\d.]+[ ,]+([\d.]+)[ ,]+([\d.]+)/i', $svg, $m) && (float) $m[2] > 0) {
            return ((float) $m[1] / (float) $m[2]) >= 1.4;
        }
        return false;
    }

    public function renderHtml(string $html, string $outPath, ?int $height = null): void
    {
        $width = config('newsflow.card_width');
        $height = $height ?: (int) config('newsflow.card_height');
        $disk = Storage::disk('public');

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }
        $name = Str::random(12);
        $htmlFile = $tmpDir . DIRECTORY_SEPARATOR . $name . '.html';
        $pngFile = $tmpDir . DIRECTORY_SEPARATOR . $name . '.png';
        $profile = $tmpDir . DIRECTORY_SEPARATOR . 'profile-' . $name;

        try {
            file_put_contents($htmlFile, $html);

            $this->screenshot($htmlFile, $pngFile, $profile, $width, $height);

            $source = @imagecreatefrompng($pngFile);
            if (!$source) {
                throw new \RuntimeException('কার্ডের ছবি পড়া যায়নি।');
            }

            $crop = imagecrop($source, ['x' => 0, 'y' => 0, 'width' => $width, 'height' => $height]);

            if (!$crop || imagesx($crop) !== $width || imagesy($crop) !== $height) {
                imagedestroy($source);
                throw new \RuntimeException('কার্ডের মাপ ঠিক হয়নি (স্ক্রিনশট ছোট এসেছে)।');
            }

            $disk->makeDirectory(dirname($outPath));
            imagejpeg($crop, $disk->path($outPath), 90);

            imagedestroy($source);
            imagedestroy($crop);
        } finally {
            @unlink($htmlFile);
            @unlink($pngFile);
            File::deleteDirectory($profile);
        }
    }

    // Preview ও থাম্বনেইলের জন্য নমুনা ছবি (না থাকলে বানায়)
    public function samplePhoto(): string
    {
        $disk = Storage::disk('public');
        $path = 'design-previews/sample-photo.jpg';

        if (!$disk->exists($path)) {
            $disk->makeDirectory('design-previews');
            $img = imagecreatetruecolor(1080, 1000);
            for ($y = 0; $y < 1000; $y++) {
                $c = imagecolorallocate($img, 40 + (int) ($y / 12), 90 + (int) ($y / 14), 140 + (int) ($y / 20));
                imageline($img, 0, $y, 1080, $y, $c);
            }
            imagejpeg($img, $disk->path($path), 85);
            imagedestroy($img);
        }

        return $path;
    }

        private function screenshot(string $htmlFile, string $pngFile, string $profile, int $width, int $height): void
    {
        $chrome = (string) config('newsflow.chrome_path');

        if ($chrome === '' || !is_file($chrome)) {
            throw new \RuntimeException('Chrome পাওয়া যায়নি। .env ফাইলে CHROME_PATH ঠিক করুন।');
        }

        $args = [
            $chrome,
            '--headless',
            '--disable-gpu',
            '--hide-scrollbars',
            '--force-device-scale-factor=1',
            '--window-size=' . $width . ',' . ($height + 200),
            '--user-data-dir=' . $profile,
            '--virtual-time-budget=4000',
            '--screenshot=' . $pngFile,
            'file:///' . str_replace('\\', '/', $htmlFile),
        ];

        if (config('newsflow.chrome_no_sandbox')) {
            $args[] = '--no-sandbox';
        }

        $process = new Process($args);
        $process->setTimeout(60);
        $process->run();

        if (!is_file($pngFile)) {
            throw new \RuntimeException('কার্ডের ছবি তৈরি হয়নি। ' . trim($process->getErrorOutput()));
        }
    }
    private function dataUri(string $file): string
    {
        $mime = mime_content_type($file) ?: 'image/jpeg';

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file));
    }



    // নির্বাচিত ফন্ট। ফাইল না পেলে bangla.ttf, তা-ও না থাকলে সিস্টেম ফন্ট
        // নির্বাচিত ফন্ট → না থাকলে ডিফল্ট ফন্ট → না থাকলে bangla.ttf → তা-ও না থাকলে সিস্টেম ফন্ট
    private function fontCss(?string $key): string
    {
        static $cache = [];

        $names = [];
        if ($key && $key !== 'default') {
            $names[] = config('newsflow.fonts.' . $key . '.file');
        }
        $names[] = config('newsflow.fonts.' . config('newsflow.default_font', 'noto_sans') . '.file');
        $names[] = 'bangla.ttf';

        foreach (array_filter($names) as $name) {
            $file = public_path('fonts/' . $name);

            if (!is_file($file)) {
                continue;
            }

            if (!isset($cache[$file])) {
                $format = str_ends_with($file, '.otf') ? 'opentype' : 'truetype';
                $cache[$file] = "@font-face{font-family:'CardBangla';src:url(data:font/ttf;base64,"
                    . base64_encode(file_get_contents($file))
                    . ") format('" . $format . "');font-weight:100 900;}";
            }

            return $cache[$file];
        }

        return '';
    }


}
