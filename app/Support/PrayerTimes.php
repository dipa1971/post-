<?php

namespace App\Support;

// নামাজের সময় হিসাব: ফজর ও এশা ১৮°, আসর হানাফি, বাংলাদেশ সময় (UTC+6)
class PrayerTimes
{
    public static function times(int $y, int $m, int $d, float $lat, float $lng, float $tz = 6.0): array
    {
        $jd = self::julian($y, $m, $d) - $lng / 360;

        $mid = fn (float $t) => self::fixHour(12 - self::sun($jd + $t)[1]);

        $byAngle = function (float $angle, float $t, bool $before) use ($jd, $lat, $mid) {
            $dec = self::sun($jd + $t)[0];
            $x = (-sin(deg2rad($angle)) - sin(deg2rad($dec)) * sin(deg2rad($lat)))
                / (cos(deg2rad($dec)) * cos(deg2rad($lat)));
            $h = rad2deg(acos(max(-1.0, min(1.0, $x)))) / 15;

            return $mid($t) + ($before ? -$h : $h);
        };

        $decAsr = self::sun($jd + 13 / 24)[0];
        $asrAngle = -rad2deg(atan(1 / (2 + tan(deg2rad(abs($lat - $decAsr))))));
        $adjust = $tz - $lng / 15;

        $raw = [
            'fajr' => $byAngle(18, 5 / 24, true),
            'sunrise' => $byAngle(0.833, 6 / 24, true),
            'dhuhr' => $mid(0.5),
            'asr' => $byAngle($asrAngle, 13 / 24, false),
            'maghrib' => $byAngle(0.833, 18 / 24, false),
            'isha' => $byAngle(18, 18 / 24, false),
        ];

        return array_map(fn ($h) => $h + $adjust, $raw);
    }

    // ঘণ্টার দশমিক মান থেকে "৫:০৪" ধরনের ১২-ঘণ্টার সময় (ইংরেজি অঙ্কে)
    public static function format(float $hours): string
    {
        $h = self::fixHour($hours + 0.5 / 60);   // কাছের মিনিটে রাউন্ড
        $hh = (int) $h;
        $mm = (int) (($h - $hh) * 60);
        $h12 = $hh % 12 ?: 12;

        return $h12 . ':' . str_pad((string) $mm, 2, '0', STR_PAD_LEFT);
    }

    private static function sun(float $jd): array
    {
        $D = $jd - 2451545.0;
        $g = self::fixAngle(357.529 + 0.98560028 * $D);
        $q = self::fixAngle(280.459 + 0.98564736 * $D);
        $L = self::fixAngle($q + 1.915 * sin(deg2rad($g)) + 0.020 * sin(deg2rad(2 * $g)));
        $e = 23.439 - 0.00000036 * $D;
        $ra = rad2deg(atan2(cos(deg2rad($e)) * sin(deg2rad($L)), cos(deg2rad($L)))) / 15;
        $eqt = $q / 15 - self::fixHour($ra);
        $dec = rad2deg(asin(sin(deg2rad($e)) * sin(deg2rad($L))));

        return [$dec, $eqt];
    }

    private static function julian(int $y, int $m, int $d): float
    {
        if ($m <= 2) {
            $y--;
            $m += 12;
        }
        $a = intdiv($y, 100);
        $b = 2 - $a + intdiv($a, 4);

        return floor(365.25 * ($y + 4716)) + floor(30.6001 * ($m + 1)) + $d + $b - 1524.5;
    }

    private static function fixAngle(float $a): float
    {
        return $a - 360 * floor($a / 360);
    }

    private static function fixHour(float $a): float
    {
        return $a - 24 * floor($a / 24);
    }
}
