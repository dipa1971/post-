<?php
/**
 * NewsFlow prototype: Bangla news cards with Imagick only (no Chrome).
 *
 * Put these 3 files in the same folder on the host:
 *   card-proto.php
 *   noto-sans-bengali-bold.ttf
 *   noto-sans-bengali-regular.ttf
 * Open:  .../check/card-proto.php   and send me a screenshot. Delete the folder afterwards.
 */

$dir = __DIR__;
$FONT_BOLD = $dir . '/noto-sans-bengali-bold.ttf';
$FONT_REG = $dir . '/noto-sans-bengali-regular.ttf';

const CARD_W = 1080;
const CARD_H = 1350;

$HEADLINES = [
    'পদ্মা সেতুতে টোল আদায়ে নতুন রেকর্ড',
    'দুর্নীতির অভিযোগে সাবেক মন্ত্রীর বিরুদ্ধে মামলা, বিজ্ঞান ও প্রযুক্তি খাতে কিংবদন্তি ব্যক্তিত্বের মৃত্যুতে শোক প্রকাশ করেছেন প্রধান উপদেষ্টা ও রাজনৈতিক নেতারা',
    'শ্রদ্ধেয় অধ্যক্ষ ক্ষুদ্র ঋণ প্রকল্পে উদ্ধৃত সংখ্যা ও বিস্ময়কর সাফল্য: ব্রাহ্মণবাড়িয়ায় কৃষ্ণচূড়া উৎসব',
    str_repeat('সংসদের অধিবেশনে বাজেট নিয়ে তীব্র বিতর্ক, বিরোধী দলের ওয়াকআউট ও সরকারি দলের পাল্টা অভিযোগ। ', 4),
];
$DATE_TEXT = 'বৃহস্পতিবার, ৩ ডিসেম্বর ২০২৬';
$SITE_NAME = 'আইপোর্টাল নিউজ';

/* ---------- small helpers ---------- */

function newDraw(string $font, float $size, string $color): ImagickDraw
{
    $d = new ImagickDraw();
    $d->setFont($font);
    $d->setFontSize($size);
    $d->setFillColor(new ImagickPixel($color));
    $d->setTextEncoding('UTF-8');
    return $d;
}

function rect(Imagick $c, float $x1, float $y1, float $x2, float $y2, string $color): void
{
    $d = new ImagickDraw();
    $d->setFillColor(new ImagickPixel($color));
    $d->rectangle($x1, $y1, $x2 - 1, $y2 - 1);
    $c->drawImage($d);
}

function blankCard(string $color = '#ffffff'): Imagick
{
    $c = new Imagick();
    $c->newImage(CARD_W, CARD_H, new ImagickPixel($color));
    return $c;
}

/** Stand-in for the article photo (the real code will use cropThumbnailImage on the downloaded photo). */
function fakePhoto(int $w, int $h): Imagick
{
    $p = new Imagick();
    $p->newPseudoImage($w, $h, 'gradient:#1d4e89-#9ec1e6');
    $d = new ImagickDraw();
    $d->setFillColor(new ImagickPixel('rgba(255,255,255,0.25)'));
    $d->circle($w * 0.7, $h * 0.35, $w * 0.7 + 160, $h * 0.35);
    $p->drawImage($d);
    return $p;
}

function put(Imagick $c, Imagick $layer, int $x, int $y): void
{
    $c->compositeImage($layer, Imagick::COMPOSITE_OVER, $x, $y);
}

/** Break text into lines that fit $maxW at this size. Returns null if a single word is too wide. */
function wrapLines(Imagick $im, string $font, int $size, string $text, int $maxW): ?array
{
    $d = newDraw($font, $size, '#000000');
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
    $lines = [];
    $cur = '';
    foreach ($words as $w) {
        $try = $cur === '' ? $w : $cur . ' ' . $w;
        if ($im->queryFontMetrics($d, $try)['textWidth'] <= $maxW) {
            $cur = $try;
            continue;
        }
        if ($cur === '') {
            return null;
        }
        $lines[] = $cur;
        if ($im->queryFontMetrics($d, $w)['textWidth'] > $maxW) {
            return null;
        }
        $cur = $w;
    }
    if ($cur !== '') {
        $lines[] = $cur;
    }
    return $lines;
}

/** Same idea as the Chrome version: start big, shrink by 2px until it fits, then shorten safely. */
function fitHeadline(Imagick $im, string $font, string $text, int $maxW, int $boxH, int $maxSize, int $minSize = 30): array
{
    for ($s = $maxSize; $s >= $minSize; $s -= 2) {
        $lines = wrapLines($im, $font, $s, $text, $maxW);
        if ($lines !== null && count($lines) * $s * 1.45 <= $boxH + 0.5) {
            return [$s, $lines, false];
        }
    }
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
    while (count($words) > 1) {
        array_pop($words);
        $lines = wrapLines($im, $font, $minSize, rtrim(implode(' ', $words), ' ,;:-') . '…', $maxW);
        if ($lines !== null && count($lines) * $minSize * 1.45 <= $boxH + 0.5) {
            return [$minSize, $lines, true];
        }
    }
    return [$minSize, [mb_substr($text, 0, 20) . '…'], true];
}

function drawLines(Imagick $c, string $font, int $size, array $lines, float $x, float $top, string $color): void
{
    $d = newDraw($font, $size, $color);
    $lh = $size * 1.45;
    $m = $c->queryFontMetrics($d, 'ক');
    $asc = $m['ascender'];
    $desc = $m['descender'];
    foreach ($lines as $i => $line) {
        $base = $top + $i * $lh + ($lh - ($asc - $desc)) / 2 + $asc;
        $c->annotateImage($d, $x, $base, 0, $line);
    }
}

function drawText(Imagick $c, string $font, int $size, string $color, string $text, float $x, float $base, string $align = 'left'): void
{
    $d = newDraw($font, $size, $color);
    if ($align === 'right') {
        $x -= $c->queryFontMetrics($d, $text)['textWidth'];
    }
    $c->annotateImage($d, $x, $base, 0, $text);
}

/* ---------- designs (ported from resources/views/cards/design1 and design2) ---------- */

function design1(string $headline, string $site, string $date, string $fb, string $fr): array
{
    $c = blankCard('#ffffff');
    put($c, fakePhoto(1080, 840), 0, 0);
    rect($c, 0, 840, 1080, 854, '#b3261e');

    [$size, $lines, $cut] = fitHeadline($c, $fb, $headline, 952, 290, 62);
    drawLines($c, $fb, $size, $lines, 64, 898, '#111111');

    drawText($c, $fb, 34, '#b3261e', $site, 64, 1302);
    drawText($c, $fr, 26, '#555555', $date, 1016, 1302, 'right');
    return [$c, $size, count($lines), $cut];
}

function design2(string $headline, string $site, string $date, string $fb, string $fr): array
{
    $c = blankCard('#000000');
    put($c, fakePhoto(1080, 1350), 0, 0);

    // dark overlay, like the CSS gradient: 0.92 at the bottom, 0.72 in the middle, 0 at the top
    $d = new ImagickDraw();
    $top = 550;
    $total = 800;
    $n = 80;
    $step = $total / $n;
    for ($i = 0; $i < $n; $i++) {
        $t = 1 - (($i + 0.5) / $n);
        $a = $t <= 0.5 ? 0.92 - 0.2 * ($t / 0.5) : 0.72 * (1 - ($t - 0.5) / 0.5);
        $d->setFillColor(new ImagickPixel(sprintf('rgba(0,0,0,%.3f)', $a)));
        $d->rectangle(0, $top + $i * $step, 1079, $top + ($i + 1) * $step - 1);
    }
    $c->drawImage($d);

    drawText($c, $fb, 34, '#ffffff', $site, 56, 100);
    rect($c, 64, 916, 184, 926, '#e8b422');

    [$size, $lines, $cut] = fitHeadline($c, $fb, $headline, 952, 320, 64);
    drawLines($c, $fb, $size, $lines, 64, 946, '#ffffff');

    drawText($c, $fr, 26, '#d6d6d6', $date, 64, 1306);
    return [$c, $size, count($lines), $cut];
}

function jpegBlob(Imagick $c, int $quality, ?int $thumbW = null): string
{
    $out = clone $c;
    if ($thumbW) {
        $out->scaleImage($thumbW, (int) round($thumbW * CARD_H / CARD_W));
    }
    $out->setImageFormat('jpeg');
    $out->setImageCompressionQuality($quality);
    return $out->getImageBlob();
}

/* ---------- full-size image mode: ?full=<design>-<headline index> ---------- */

if (isset($_GET['full'])) {
    [$dn, $hi] = array_map('intval', explode('-', (string) $_GET['full']) + [1, 0]);
    $fn = $dn === 2 ? 'design2' : 'design1';
    [$c] = $fn($HEADLINES[$hi] ?? $HEADLINES[0], $SITE_NAME, $DATE_TEXT, $FONT_BOLD, $FONT_REG);
    header('Content-Type: image/jpeg');
    echo jpegBlob($c, 90);
    exit;
}

/* ---------- page ---------- */

header('Content-Type: text/html; charset=utf-8');
echo '<html><head><meta charset="utf-8"><title>NewsFlow card prototype</title></head>';
echo '<body style="font-family:Arial,sans-serif;max-width:1000px;margin:20px auto">';
echo '<h2>NewsFlow card prototype (Imagick only)</h2>';

$problems = [];
foreach ([$FONT_BOLD, $FONT_REG] as $f) {
    if (!is_file($f)) {
        $problems[] = 'Missing font file: ' . basename($f);
    }
}
if (!extension_loaded('imagick')) {
    $problems[] = 'Imagick is not loaded';
}
if ($problems) {
    echo '<p style="color:#b3261e">' . htmlspecialchars(implode(' | ', $problems)) . '</p></body></html>';
    exit;
}

echo '<p>Check: Bangla letters joined correctly, headline inside its box, long headlines shortened with "…". '
    . 'Time per card is shown under each image. Click an image for the full-size card.</p>';
echo '<div style="display:flex;flex-wrap:wrap;gap:16px">';

foreach (['design1', 'design2'] as $di => $fn) {
    foreach ($HEADLINES as $hi => $headline) {
        try {
            $t0 = microtime(true);
            [$c, $size, $lineCount, $cut] = $fn($headline, $SITE_NAME, $DATE_TEXT, $FONT_BOLD, $FONT_REG);
            $blob = jpegBlob($c, 80, 440);
            $ms = round((microtime(true) - $t0) * 1000);
            echo '<div style="width:440px"><a href="?full=' . ($di + 1) . '-' . $hi . '" target="_blank">'
                . '<img style="width:440px;border:1px solid #ccc" src="data:image/jpeg;base64,' . base64_encode($blob) . '"></a>'
                . '<div style="font-size:13px">' . $fn . ' / headline ' . ($hi + 1)
                . ' | font ' . $size . 'px | ' . $lineCount . ' lines | ' . ($cut ? 'SHORTENED | ' : '')
                . $ms . ' ms</div></div>';
        } catch (Throwable $e) {
            echo '<div style="width:440px;color:#b3261e">' . $fn . ' / headline ' . ($hi + 1)
                . ' error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}
echo '</div></body></html>';
