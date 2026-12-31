<?php

namespace App\Services;

use App\Models\CustomDesign;
use App\Models\Site;
use App\Support\Bangla;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Imagick;
use ImagickDraw;
use ImagickPixel;
use RuntimeException;

/**
 * Chrome ছাড়া কার্ড বানায়, শুধু PHP-র Imagick দিয়ে (shared hosting-এর জন্য)।
 * ImageMagick 7 বাংলা যুক্তাক্ষর ঠিকমতো সাজাতে পারে, তাই লেখা Imagick-ই আঁকে।
 *
 * পারে : design1 থেকে design5, design6/design7 (গোল লোগো), এবং "নিজের ডিজাইন"
 *        (layout: bottom, top, circle, overlay)
 * দৈনিক কার্ডও (সকাল, আবহাওয়া, নামাজ, শীর্ষ ১০) পারে
 * পারে না (এখনো): overlay layout-এর text-shadow
 */
class ImagickCardRenderer
{
    public const SUPPORTED = ['design1', 'design2', 'design3', 'design4', 'design5'];

    private const W = 1080;
    private const H = 1200;
    private const DAILY_H = 1350;
    private const LINE_HEIGHT = 1.45;   // layout.blade.php-র .hl { line-height: 1.45 }

    private string $bold = '';
    private string $regular = '';
    private ?Imagick $meter = null;
    private array $widthCache = [];
    private array $metricCache = [];

    public function render(Site $site, string $headline, string $photoPath, string $outPath, ?array $cfg = null, array $meta = []): void
    {
        if (!extension_loaded('imagick')) {
            throw new RuntimeException('Imagick এক্সটেনশন চালু নেই।');
        }

        [$kind, $cfg] = $this->resolve($site, $cfg);
        $this->loadFonts((string) ($cfg['font'] ?? 'default'));

        $disk = Storage::disk('public');
        $photo = $this->loadPhoto($disk->path($photoPath));
        $logo = $this->loadLogo($site, $disk);
        $siteName = trim((string) $site->name);
        $date = Bangla::date(now());
        $headline = trim($headline);

        $c = new Imagick();
        $c->newImage(self::W, self::H, new ImagickPixel($kind === 'design4' ? '#f1eee8' : '#ffffff'));

        try {
            if ($kind === 'custom') {
                $this->custom($c, $photo, $logo, $site, $disk, $siteName, $date, $headline, $cfg, $meta);
            } else {
                $args = [$c, $photo, $logo, $siteName, $date, $headline];
                match ($kind) {
                    'design2' => $this->design2(...$args),
                    'design3' => $this->design3(...$args),
                    'design4' => $this->design4(...$args),
                    'design5' => $this->design5(...$args),
                    default => $this->design1(...$args),
                };
            }

            $c->setImageFormat('jpeg');
            $c->setImageCompressionQuality(90);
            $c->stripImage();

            $disk->makeDirectory(dirname($outPath));
            if (!$c->writeImage($disk->path($outPath))) {
                throw new RuntimeException('কার্ডের ছবি সেভ করা যায়নি।');
            }
        } finally {
            $c->clear();
            $photo->clear();
            if ($logo) {
                $logo->clear();
            }
        }
    }

    /* ------------------------------------------------------------------
     * দৈনিক কার্ড (resources/views/cards/daily.blade.php থেকে নেওয়া মাপ ও রং), 1080×1350
     * ------------------------------------------------------------------ */

    public function renderDaily(Site $site, array $card, string $outPath): void
    {
        if (!extension_loaded('imagick')) {
            throw new RuntimeException('Imagick এক্সটেনশন চালু নেই।');
        }

        $this->loadFonts('default');
        $disk = Storage::disk('public');
        $logo = $this->loadLogo($site, $disk);
        $type = (string) $card['type'];

        [$from, $to] = [
            'morning' => ['#f7a541', '#e0522b'],
            'weather' => ['#2278bd', '#112f52'],
            'prayer' => ['#10675c', '#0a2c38'],
            'top10' => ['#1d3358', '#0b1322'],
        ][$type] ?? ['#f7a541', '#e0522b'];

        $c = new Imagick();
        $c->newPseudoImage(self::W, self::DAILY_H, "gradient:{$from}-{$to}");

        try {
            $line = 'rgba(255,255,255,0.3)';
            $titleSize = $type === 'top10' ? 74 : 92;
            $y = 84 + $titleSize * 0.7;
            $this->text($c, $this->bold, $titleSize, '#ffffff', (string) $card['title'], 72, $y);
            $y = 84 + $titleSize * 1.35 + 6;

            if (!empty($card['subtitle'])) {
                $this->text($c, $this->regular, 46, '#ffffff', (string) $card['subtitle'], 72, $y + 34);
                $y += 70;
            }

            if ($type === 'morning') {
                [$size, $lines] = $this->fit($this->regular, $this->words((string) $card['text']), 936, 600, 54);
                $top = 700 - count($lines) * $size * self::LINE_HEIGHT / 2;
                $this->lines($c, $this->regular, $size, $lines, 72, $top, 936, 'left', '#ffffff');
            } elseif ($type === 'weather' || $type === 'prayer') {
                if ($type === 'weather') {
                    $this->text($c, $this->bold, 200, '#ffffff', (string) $card['big'], 72, $y + 130);
                    $this->text($c, $this->regular, 56, '#ffffff', (string) $card['desc'], 72, $y + 290);
                    $y += 344;
                }
                $y += 34;
                $count = max(1, count($card['rows']));
                $rowH = min($type === 'weather' ? 100 : 118, (int) ((1180 - $y) / $count));
                $size = min($type === 'weather' ? 46 : 52, (int) ($rowH * 0.55));
                foreach ($card['rows'] as $row) {
                    $this->text($c, $this->regular, $size, '#ffffff', (string) $row[0], 72, $y + $rowH / 2);
                    $this->text($c, $this->bold, $size, '#ffffff', (string) $row[1], 1008, $y + $rowH / 2, 'right');
                    $this->rect($c, 72, $y + $rowH - 2, 1008, $y + $rowH, $line);
                    $y += $rowH;
                }
            } else {
                $y += 26;
                foreach (array_slice(array_values($card['items']), 0, 10) as $i => $title) {
                    $cy = $y + 44;
                    $d = new ImagickDraw();
                    $d->setFillColor(new ImagickPixel('#ffffff'));
                    $d->circle(103, $cy, 103, $cy - 31);
                    $c->drawImage($d);
                    $this->text($c, $this->bold, 32, '#12263f', Bangla::digits($i + 1), 103, $cy, 'center');

                    // শিরোনাম সর্বোচ্চ ২ লাইন, বেশি হলে "…"
                    [$size, $lines] = $this->fit($this->regular, $this->words((string) $title), 848, 84, 32, 28);
                    $top = $cy - count($lines) * $size * 1.3 / 2 - $size * 0.075;
                    foreach ($lines as $n => $l) {
                        $this->text($c, $this->regular, $size, '#ffffff', implode(' ', $l['w']), 160, $top + ($n + 0.5) * $size * 1.3);
                    }
                    $y += 88;
                }
            }

            // নিচের সারি
            $this->rect($c, 72, 1186, 1008, 1188, $line);
            if ($logo) {
                $w = $logo->getImageWidth();
                $this->rect($c, 72, 1214, 72 + $w + 36, 1214 + $logo->getImageHeight() + 16, '#ffffff');
                $this->put($c, $logo, 90, 1222);
            } else {
                $this->text($c, $this->bold, 36, '#ffffff', trim((string) $site->name), 72, 1250);
            }
            $this->text($c, $this->regular, 30, '#ffffff', Bangla::date(now()), 1008, 1250, 'right');

            $c->setImageFormat('jpeg');
            $c->setImageCompressionQuality(90);
            $c->stripImage();
            $disk->makeDirectory(dirname($outPath));
            if (!$c->writeImage($disk->path($outPath))) {
                throw new RuntimeException('কার্ডের ছবি সেভ করা যায়নি।');
            }
        } finally {
            $c->clear();
            if ($logo) {
                $logo->clear();
            }
        }
    }

    /** কোন ডিজাইন চলবে: [ধরন, cfg]। CardRenderer::html()-এর একই নিয়ম */
    private function resolve(Site $site, ?array $cfg): array
    {
        if ($cfg !== null) {
            return ['custom', array_merge(CustomDesign::defaults(), $cfg)];
        }

        $design = (string) $site->design;

        if (str_starts_with($design, 'custom_')) {
            $custom = CustomDesign::where('site_id', $site->id)->find((int) substr($design, 7));
            if ($custom) {
                return ['custom', $custom->cfg()];
            }
        } elseif (isset(CardRenderer::PRESETS[$design])) {
            return ['custom', array_merge(CustomDesign::defaults(), CardRenderer::PRESETS[$design])];
        } elseif (in_array($design, self::SUPPORTED, true)) {
            return [$design, ['font' => 'default']];
        }

        Log::warning('Imagick রেন্ডারার "' . $design . '" ডিজাইন জানে না, design1 ব্যবহার হলো।');

        return ['design1', ['font' => 'default']];
    }

    /* ------------------------------------------------------------------
     * ডিজাইন ১–৫ (resources/views/cards/design1..5.blade.php থেকে নেওয়া মাপ ও রং)
     * ------------------------------------------------------------------ */

    private function design1(Imagick $c, Imagick $photo, ?Imagick $logo, string $site, string $date, string $headline): void
    {
        $this->put($c, $this->cover($photo, 1080, 690), 0, 0);
        $this->rect($c, 0, 690, 1080, 704, '#b3261e');

        [$size, $lines] = $this->fit($this->bold, $this->words($headline), 952, 290, 62);
        $this->lines($c, $this->bold, $size, $lines, 64, 748, 952, 'left', '#111111');

        $this->footer($c, $logo, $site, $date, 64, 1016, 1166, '#b3261e', '#555555');
    }

    private function design2(Imagick $c, Imagick $photo, ?Imagick $logo, string $site, string $date, string $headline): void
    {
        $this->put($c, $this->cover($photo, 1080, 1200), 0, 0);
        $this->shade($c, '#000000', 0.92, 400, 800);

        $topCy = 48 + ($logo ? $logo->getImageHeight() / 2 : 28);
        if ($logo) {
            $this->put($c, $logo, 56, (int) round($topCy - $logo->getImageHeight() / 2));
        } else {
            $this->text($c, $this->bold, 34, '#ffffff', $site, 56, $topCy);
        }

        $this->rect($c, 64, 766, 184, 776, '#e8b422');

        [$size, $lines] = $this->fit($this->bold, $this->words($headline), 952, 320, 64);
        $this->lines($c, $this->bold, $size, $lines, 64, 796, 952, 'left', '#ffffff');

        $this->text($c, $this->regular, 26, '#d6d6d6', $date, 64, 1166 - 18);
    }

    private function design3(Imagick $c, Imagick $photo, ?Imagick $logo, string $site, string $date, string $headline): void
    {
        $this->put($c, $this->cover($photo, 1080, 1200), 0, 0);
        $this->rect($c, 0, 680, 1080, 1200, '#0f1b2d');
        $this->rect($c, 0, 680, 18, 1200, '#e8b422');

        [$size, $lines] = $this->fit($this->bold, $this->words($headline), 950, 330, 62);
        $this->lines($c, $this->bold, $size, $lines, 70, 728, 950, 'left', '#ffffff');

        $this->footer($c, $logo, $site, $date, 70, 1020, 1166, '#e8b422', '#c9d1dc');
    }

    private function design4(Imagick $c, Imagick $photo, ?Imagick $logo, string $site, string $date, string $headline): void
    {
        for ($i = 10; $i >= 1; $i--) {
            $this->rect($c, 48 - $i, 48 - $i + 6, 1032 + $i, 658 + $i + 6, 'rgba(0,0,0,0.012)');
        }
        $this->rect($c, 48, 48, 1032, 658, '#ffffff');
        $this->put($c, $this->cover($photo, 960, 586), 60, 60);

        [$size, $lines] = $this->fit($this->bold, $this->words($headline), 936, 300, 58);
        $this->lines($c, $this->bold, $size, $lines, 72, 700, 936, 'left', '#1c1c1c');

        $this->rect($c, 72, 1022, 212, 1028, '#1f3864');
        $this->footer($c, $logo, $site, $date, 72, 1008, 1160, '#1f3864', '#555555');
    }

    private function design5(Imagick $c, Imagick $photo, ?Imagick $logo, string $site, string $date, string $headline): void
    {
        $this->rect($c, 0, 0, 1080, 520, '#0f3d3e');
        [$size, $lines] = $this->fit($this->bold, $this->words($headline), 952, 360, 62);
        $this->lines($c, $this->bold, $size, $lines, 64, 56, 952, 'left', '#ffffff');

        $this->put($c, $this->cover($photo, 1080, 680), 0, 520);

        $contentH = $logo ? $logo->getImageHeight() : 56;
        $leftW = $logo ? $logo->getImageWidth() : $this->width($this->bold, 34, $site);
        $dateW = $this->width($this->regular, 26, $date);
        $boxW = (int) ceil(34 + $leftW + 24 + $dateW + 34);
        $boxH = $contentH + 36;
        $top = self::H - $boxH;
        $cy = $top + 18 + $contentH / 2;

        $this->rect($c, 0, $top, $boxW, self::H, '#ffffff');
        if ($logo) {
            $this->put($c, $logo, 34, (int) round($cy - $logo->getImageHeight() / 2));
        } else {
            $this->text($c, $this->bold, 34, '#0f3d3e', $site, 34, $cy);
        }
        $this->text($c, $this->regular, 26, '#333333', $date, 34 + $leftW + 24, $cy);
    }

    /* ------------------------------------------------------------------
     * design6, design7 ও নিজের ডিজাইন (resources/views/cards/custom.blade.php)
     * ------------------------------------------------------------------ */

    private function custom(Imagick $c, Imagick $photo, ?Imagick $logo, Site $site, $disk, string $siteName, string $date, string $headline, array $cfg, array $meta): void
    {
        $layout = (string) $cfg['layout'];
        $panel = (string) $cfg['panel_color'];
        $accent = (string) $cfg['accent_color'];
        $metaColor = (string) $cfg['meta_color'];
        $align = in_array($cfg['align'], ['left', 'center', 'right'], true) ? $cfg['align'] : 'left';
        $maxSize = (int) $cfg['font_size'];
        $bar = !empty($cfg['accent_bar']);
        $showBrand = !empty($cfg['show_brand']);

        $category = ($site->card_show_category ?? true)
            ? (trim((string) ($meta['category'] ?? '')) ?: null) : null;
        $url = ($site->card_show_url ?? true) ? ($site->domain() ?: null) : null;
        $tag = trim((string) $site->card_photo_tag) ?: null;

        $parts = [];
        if ($category) {
            $parts[] = $category;
        }
        if (!empty($cfg['show_date'])) {
            $parts[] = $date;
        }
        $metaLine = implode(' | ', $parts);

        [$words, $lead] = $this->splitHeadline($headline, !empty($cfg['two_tone']));
        $hl = function (int $w, int $h, float $x, float $top) use ($c, $words, $lead, $cfg, $maxSize, $align): void {
            [$size, $lines] = $this->fit($this->bold, $words, $w, $h, $maxSize);
            $this->lines($c, $this->bold, $size, $lines, $x, $top, $w, $align, (string) $cfg['text_color'], $lead, (string) $cfg['lead_color']);
        };

        if ($layout === 'circle') {
            $this->put($c, $this->cover($photo, 1080, 710), 0, 0);
            if ($tag) {
                $this->photoTag($c, $tag, 56, 640);
            }
            $this->rect($c, 0, 710, 1080, 1200, $panel);
            if ($bar) {
                $this->rect($c, 0, 710, 1080, 722, $accent);
            }
            $this->badge($c, $site, $disk, $siteName, $cfg);
            $hl(952, 262, 64, 835);

            // নিচের পাতলা পট্টি: বাঁয়ে ওয়েব ঠিকানা, ডানে তারিখ/বিভাগ
            $this->rect($c, 0, 1116, 1080, 1200, 'rgba(0,0,0,0.10)');
            if ($url) {
                $this->text($c, $this->regular, 26, $metaColor, $url, 56, 1158);
            }
            if ($metaLine !== '') {
                $this->text($c, $this->regular, 26, $metaColor, $metaLine, 1024, 1158, 'right');
            }
            return;
        }

        if ($layout === 'overlay') {
            $this->put($c, $this->cover($photo, 1080, 1200), 0, 0);
            $this->shade($c, $panel, ((int) $cfg['overlay']) / 100, 340, 860);
            if ($tag) {
                $this->photoTag($c, $tag, 56, 48);
            }
            if ($bar) {
                $barLeft = ['left' => 64, 'center' => 480, 'right' => 896][$align];
                $this->rect($c, $barLeft, 734, $barLeft + 120, 744, $accent);
            }
            $hl(952, 330, 64, 760);
            $this->footer($c, $logo, $siteName, $metaLine, 64, 1016, 1160, $metaColor, $metaColor, $showBrand);
            return;
        }

        if ($layout === 'top') {
            $this->put($c, $this->cover($photo, 1080, 660), 0, 540);
            if ($tag) {
                $this->photoTag($c, $tag, 56, 1112);
            }
            $this->rect($c, 0, 0, 1080, 540, $panel);
            $hl(952, 350, 64, 60);
            $this->footer($c, $logo, $siteName, $metaLine, 64, 1016, 510, $metaColor, $metaColor, $showBrand);
            if ($bar) {
                $this->rect($c, 0, 540, 1080, 554, $accent);
            }
            return;
        }

        // bottom (ডিফল্ট)
        $this->put($c, $this->cover($photo, 1080, 680), 0, 0);
        if ($tag) {
            $this->photoTag($c, $tag, 56, 620);
        }
        $this->rect($c, 0, 680, 1080, 1200, $panel);
        $hl(952, 290, 64, 738);
        $this->footer($c, $logo, $siteName, $metaLine, 64, 1016, 1166, $metaColor, $metaColor, $showBrand);
        if ($bar) {
            $this->rect($c, 0, 680, 1080, 694, $accent);
        }
    }

    /** গোল বাক্স (লম্বা লোগো হলে ডিম্বাকার): প্যানেলের রঙের বর্ডার, ভেতরে সাদা */
    private function badge(Imagick $c, Site $site, $disk, string $siteName, array $cfg): void
    {
        $icon = $this->loadIcon($site, $disk);
        $wide = $icon && $icon->getImageWidth() / max(1, $icon->getImageHeight()) >= 1.4;

        [$x1, $y1, $x2, $y2] = $wide ? [310, 625, 770, 795] : [440, 610, 640, 810];
        $r = ($y2 - $y1) / 2;

        foreach ([[0, (string) $cfg['panel_color']], [10, '#ffffff']] as [$in, $color]) {
            $d = new ImagickDraw();
            $d->setFillColor(new ImagickPixel($color));
            $d->roundRectangle($x1 + $in, $y1 + $in, $x2 - $in, $y2 - $in, $r - $in, $r - $in);
            $c->drawImage($d);
        }

        if ($icon) {
            $icon->thumbnailImage($wide ? 400 : 140, $wide ? 120 : 140, true);
            $this->put($c, $icon, (int) round(540 - $icon->getImageWidth() / 2), (int) round(710 - $icon->getImageHeight() / 2));
            $icon->clear();
            return;
        }

        $initial = mb_substr($siteName, 0, 1) ?: 'ন';
        $color = CustomDesign::darker((string) $cfg['panel_color'], (string) $cfg['text_color']);
        $this->text($c, $this->bold, 100, $color, $initial, 540, 710, 'center');
    }

    /** ছবির ওপরে ছোট কালো ট্যাগ (যেমন "ছবি: প্রতিনিধি") */
    private function photoTag(Imagick $c, string $tag, float $x, float $top): void
    {
        $w = $this->width($this->regular, 24, $tag) + 36;
        $h = 48;
        $d = new ImagickDraw();
        $d->setFillColor(new ImagickPixel('rgba(0,0,0,0.5)'));
        $d->roundRectangle($x, $top, $x + $w, $top + $h, 6, 6);
        $c->drawImage($d);
        $this->text($c, $this->regular, 24, '#ffffff', $tag, $x + 18, $top + $h / 2);
    }

    /** "প্রথম অংশ, বাকি অংশ" ভাগ করলে প্রথম অংশের শব্দ-সংখ্যা ফেরত দেয় (two_tone রঙের জন্য) */
    private function splitHeadline(string $headline, bool $twoTone): array
    {
        $words = $this->words($headline);
        $lead = 0;
        if ($twoTone) {
            $parts = preg_split('/(?<=,)\s*/u', $headline, 2);
            if (is_array($parts) && count($parts) === 2 && trim($parts[1]) !== '') {
                $lead = count($this->words($parts[0]));
            }
        }

        return [$words, $lead];
    }

    /* ------------------------------------------------------------------
     * ছবি ও লোগো
     * ------------------------------------------------------------------ */

    private function loadPhoto(string $file): Imagick
    {
        if (!is_file($file)) {
            throw new RuntimeException('কার্ডের ছবি পাওয়া যায়নি।');
        }

        $p = new Imagick();
        $p->setOption('jpeg:size', '2400x2400');   // বড় JPEG কম মেমরিতে খোলার জন্য
        $p->readImage($file);
        $p->setIteratorIndex(0);

        if (method_exists($p, 'autoOrient')) {
            $p->autoOrient();
        } elseif (method_exists($p, 'autoOrientImage')) {
            $p->autoOrientImage();
        }

        if ($p->getImageAlphaChannel()) {
            $p->setImageBackgroundColor(new ImagickPixel('white'));
            $flat = $p->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
            $p->clear();
            $p = $flat;
        }

        if ($p->getImageWidth() > 2400 || $p->getImageHeight() > 2400) {
            $p->thumbnailImage(2400, 2400, true);
        }

        return $p;
    }

    private function loadLogo(Site $site, $disk): ?Imagick
    {
        if (!$site->logo_path || !$disk->exists($site->logo_path)) {
            return null;
        }

        try {
            $l = new Imagick($disk->path($site->logo_path));
            $l->setIteratorIndex(0);
            $l->thumbnailImage(380, 80, true);   // CSS: height 80px, max-width 380px, contain
            return $l;
        } catch (\Throwable $e) {
            Log::warning('লোগো পড়া যায়নি: ' . $e->getMessage());
            return null;
        }
    }

    /** গোল বাক্সের ছবি: আইকন থাকলে আইকন, না থাকলে লোগো */
    private function loadIcon(Site $site, $disk): ?Imagick
    {
        $path = ($site->icon_path && $disk->exists($site->icon_path)) ? $site->icon_path
            : (($site->logo_path && $disk->exists($site->logo_path)) ? $site->logo_path : null);
        if (!$path) {
            return null;
        }

        try {
            $i = new Imagick($disk->path($path));
            $i->setIteratorIndex(0);
            $i->thumbnailImage(600, 600, true);
            return $i;
        } catch (\Throwable $e) {
            Log::warning('আইকন পড়া যায়নি: ' . $e->getMessage());
            return null;
        }
    }

    /** background-size: cover, মাঝখান থেকে কাটা */
    private function cover(Imagick $photo, int $w, int $h): Imagick
    {
        $layer = clone $photo;
        $layer->cropThumbnailImage($w, $h);
        return $layer;
    }

    /* ------------------------------------------------------------------
     * আঁকার ছোট কাজ
     * ------------------------------------------------------------------ */

    private function put(Imagick $c, Imagick $layer, int $x, int $y): void
    {
        $c->compositeImage($layer, Imagick::COMPOSITE_OVER, $x, $y);
    }

    private function rect(Imagick $c, float $x1, float $y1, float $x2, float $y2, string $color): void
    {
        $d = new ImagickDraw();
        $d->setFillColor(new ImagickPixel($color));
        $d->rectangle($x1, $y1, $x2 - 1, $y2 - 1);
        $c->drawImage($d);
    }

    /**
     * নিচ থেকে ওপরে মিলিয়ে যাওয়া ছায়া (CSS gradient-এর মতো):
     * নিচে $o, মাঝখানে $o×0.75, ওপরে ০। design2 এ $o=0.92 আর মাঝে 0.72 প্রায় একই
     */
    private function shade(Imagick $c, string $hex, float $o, int $top, int $height): void
    {
        $hex = ltrim($hex, '#');
        $rgb = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];

        $d = new ImagickDraw();
        $n = (int) round($height / 10);
        $step = $height / $n;
        for ($i = 0; $i < $n; $i++) {
            $t = 1 - (($i + 0.5) / $n);   // ০ = নিচ, ১ = ওপর
            $a = $t <= 0.5 ? $o * (1 - 0.25 * ($t / 0.5)) : $o * 0.75 * (1 - ($t - 0.5) / 0.5);
            $d->setFillColor(new ImagickPixel(sprintf('rgba(%d,%d,%d,%.3f)', $rgb[0], $rgb[1], $rgb[2], $a)));
            $d->rectangle(0, $top + $i * $step, 1079, $top + ($i + 1) * $step - 1);
        }
        $c->drawImage($d);
    }

    /** নিচের সারি: বাঁয়ে লোগো/সাইটের নাম, ডানে তারিখ (যেটা ফাঁকা সেটা বাদ) */
    private function footer(Imagick $c, ?Imagick $logo, string $site, string $right, float $x1, float $x2, float $bottom, string $siteColor, string $rightColor, bool $showBrand = true): void
    {
        if (!$showBrand && $right === '') {
            return;
        }

        $h = ($showBrand && $logo) ? $logo->getImageHeight() : ($showBrand ? 56 : 44);
        $cy = $bottom - $h / 2;

        if ($showBrand) {
            if ($logo) {
                $this->put($c, $logo, (int) $x1, (int) round($cy - $logo->getImageHeight() / 2));
            } else {
                $this->text($c, $this->bold, 34, $siteColor, $site, $x1, $cy);
            }
        }
        if ($right !== '') {
            $this->text($c, $this->regular, 26, $rightColor, $right, $x2, $cy, 'right');
        }
    }

    /** এক লাইনের লেখা। $cy হলো লাইনের মাঝের উচ্চতা */
    private function text(Imagick $c, string $font, int $size, string $color, string $text, float $x, float $cy, string $align = 'left'): void
    {
        $d = $this->draw($font, $size, $color);
        if ($align === 'right') {
            $x -= $this->width($font, $size, $text);
        } elseif ($align === 'center') {
            $x -= $this->width($font, $size, $text) / 2;
        }
        $m = $this->metrics($font, $size);
        $c->annotateImage($d, $x, $cy + ($m['ascender'] + $m['descender']) / 2, 0, $text);
    }

    /**
     * একাধিক লাইনের শিরোনাম। $x, $top, $boxW হলো বাক্সের বাঁ-কিনারা, ওপরের কিনারা, চওড়া।
     * প্রথম $leadCount শব্দ $leadColor রঙে (two_tone), বাকি $color রঙে।
     */
    private function lines(Imagick $c, string $font, int $size, array $lines, float $x, float $top, float $boxW, string $align, string $color, int $leadCount = 0, string $leadColor = ''): void
    {
        $lh = $size * self::LINE_HEIGHT;
        $m = $this->metrics($font, $size);
        $space = $this->spaceWidth($font, $size);

        foreach ($lines as $li => $line) {
            $base = $top + $li * $lh + ($lh - ($m['ascender'] - $m['descender'])) / 2 + $m['ascender'];
            $words = $line['w'];

            $total = $space * (count($words) - 1);
            foreach ($words as $w) {
                $total += $this->width($font, $size, $w);
            }
            $startX = $align === 'center' ? $x + ($boxW - $total) / 2
                : ($align === 'right' ? $x + $boxW - $total : $x);

            // পাশাপাশি একই রঙের শব্দগুলো একসাথে আঁকি
            $runs = [];
            foreach ($words as $j => $w) {
                $col = ($line['s'] + $j) < $leadCount ? $leadColor : $color;
                if ($runs && $runs[array_key_last($runs)]['c'] === $col) {
                    $runs[array_key_last($runs)]['t'] .= ' ' . $w;
                } else {
                    $runs[] = ['t' => $w, 'c' => $col];
                }
            }

            $cx = $startX;
            foreach ($runs as $r) {
                $c->annotateImage($this->draw($font, $size, $r['c']), $cx, $base, 0, $r['t']);
                $cx += $this->width($font, $size, $r['t']) + $space;
            }
        }
    }

    /* ------------------------------------------------------------------
     * লেখা মাপা ও শিরোনাম বাক্সে বসানো
     * ------------------------------------------------------------------ */

    private function loadFonts(string $key): void
    {
        $map = config('newsflow.imagick_fonts', []);
        $default = config('newsflow.default_font', 'noto_sans');
        $use = ($key === 'default' || !isset($map[$key])) ? $default : $key;
        $pair = $map[$use] ?? ($map['noto_sans'] ?? null);
        if (!$pair) {
            throw new RuntimeException('config/newsflow.php-তে imagick_fonts নেই।');
        }

        foreach (['bold', 'regular'] as $kind) {
            $file = public_path('fonts/' . $pair[$kind]);
            if (!is_file($file)) {
                throw new RuntimeException('ফন্ট ফাইল পাওয়া যায়নি: public/fonts/' . $pair[$kind]);
            }
            $this->{$kind} = $file;
        }
    }

    private function words(string $text): array
    {
        return preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function draw(string $font, int $size, string $color): ImagickDraw
    {
        $d = new ImagickDraw();
        $d->setFont($font);
        $d->setFontSize($size);
        $d->setFillColor(new ImagickPixel($color));
        $d->setTextEncoding('UTF-8');
        return $d;
    }

    private function meter(): Imagick
    {
        if (!$this->meter) {
            $this->meter = new Imagick();
            $this->meter->newImage(16, 16, new ImagickPixel('white'));
        }
        return $this->meter;
    }

    private function width(string $font, int $size, string $text): float
    {
        $key = $font . '|' . $size . '|' . $text;
        return $this->widthCache[$key] ??= (float) $this->meter()
            ->queryFontMetrics($this->draw($font, $size, '#000000'), $text)['textWidth'];
    }

    private function metrics(string $font, int $size): array
    {
        $key = $font . '|' . $size;
        return $this->metricCache[$key] ??= $this->meter()
            ->queryFontMetrics($this->draw($font, $size, '#000000'), 'ক');
    }

    private function spaceWidth(string $font, int $size): float
    {
        return $this->width($font, $size, 'ক ক') - 2 * $this->width($font, $size, 'ক');
    }

    /**
     * শব্দ ধরে লাইন ভাঙা। প্রতিটা লাইন ['w' => শব্দের তালিকা, 's' => প্রথম শব্দের নম্বর]।
     * কোনো একটা শব্দই চওড়া হলে null
     */
    private function wrap(string $font, int $size, array $words, int $maxW): ?array
    {
        $space = $this->spaceWidth($font, $size);
        $lines = [];
        $cur = [];
        $start = 0;
        $curW = 0.0;

        foreach ($words as $i => $w) {
            $ww = $this->width($font, $size, $w);
            if ($ww > $maxW) {
                return null;
            }
            $next = $cur ? $curW + $space + $ww : $ww;
            if ($next <= $maxW) {
                if (!$cur) {
                    $start = $i;
                }
                $cur[] = $w;
                $curW = $next;
                continue;
            }
            $lines[] = ['w' => $cur, 's' => $start];
            $cur = [$w];
            $start = $i;
            $curW = $ww;
        }
        if ($cur) {
            $lines[] = ['w' => $cur, 's' => $start];
        }

        // যোগফলের হিসাব মিলিয়ে নিই: আসল লাইন মেপে দেখি
        foreach ($lines as $line) {
            if ($this->width($font, $size, implode(' ', $line['w'])) > $maxW) {
                return null;
            }
        }

        return $lines;
    }

    private function fits(?array $lines, int $size, int $boxH): bool
    {
        return $lines !== null && count($lines) * $size * self::LINE_HEIGHT <= $boxH + 0.5;
    }

    /**
     * সবচেয়ে বড় যে অক্ষর-মাপে শিরোনাম বাক্সে আঁটে (২ করে কমিয়ে, সর্বনিম্ন $minSize)।
     * তাতেও না আঁটলে শেষের শব্দ বাদ দিয়ে "…" বসায়।
     * ফেরত: [অক্ষরের মাপ, লাইনের তালিকা]
     */
    private function fit(string $font, array $words, int $maxW, int $boxH, int $maxSize, int $minSize = 30): array
    {
        $words = array_values($words);
        if (!$words) {
            return [$maxSize, []];
        }
        $maxSize = max($minSize, $maxSize);

        $sizes = [];
        for ($s = $maxSize; $s >= $minSize; $s -= 2) {
            $sizes[] = $s;
        }

        // বাইনারি সার্চ: বড় মাপ থেকে ছোটর দিকে প্রথম যেটা আঁটে
        $lo = 0;
        $hi = count($sizes) - 1;
        $best = null;
        while ($lo <= $hi) {
            $mid = intdiv($lo + $hi, 2);
            $lines = $this->wrap($font, $sizes[$mid], $words, $maxW);
            if ($this->fits($lines, $sizes[$mid], $boxH)) {
                $best = [$sizes[$mid], $lines];
                $hi = $mid - 1;
            } else {
                $lo = $mid + 1;
            }
        }
        if ($best) {
            return $best;
        }

        // ছাঁটাই: সর্বনিম্ন মাপে সবচেয়ে বেশি যত শব্দ আঁটে
        $lo = 1;
        $hi = count($words) - 1;
        $bestLines = null;
        while ($lo <= $hi) {
            $mid = intdiv($lo + $hi, 2);
            $cand = array_slice($words, 0, $mid);
            $last = count($cand) - 1;
            $cand[$last] = preg_replace('/[\s,;:\-–—।]+$/u', '', $cand[$last]) . '…';
            $lines = $this->wrap($font, $minSize, $cand, $maxW);
            if ($this->fits($lines, $minSize, $boxH)) {
                $bestLines = $lines;
                $lo = $mid + 1;
            } else {
                $hi = $mid - 1;
            }
        }

        return [$minSize, $bestLines ?? [['w' => [mb_substr(implode(' ', $words), 0, 18) . '…'], 's' => 0]]];
    }
}
