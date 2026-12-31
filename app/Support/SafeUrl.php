<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

class SafeUrl
{
    private const MAX_REDIRECTS = 3;
    private const REDIRECT_CODES = [301, 302, 303, 307, 308];

    // PHP-র নিজের ফিল্টারে যেগুলো ধরা পড়ে না (CGNAT, টেস্ট রেঞ্জ ইত্যাদি)
    private const EXTRA_BLOCKED_V4 = [
        '100.64.0.0/10',
        '192.0.0.0/24',
        '192.0.2.0/24',
        '198.18.0.0/15',
        '198.51.100.0/24',
        '203.0.113.0/24',
    ];

    public static function get(string $url, int $timeout = 15, array $options = [], array $headers = [])
    {
        $current = $url;

        for ($hop = 0; ; $hop++) {
            $pin = self::assertPublic($current);

            $opts = $options;
            $opts['allow_redirects'] = false;
            // নামতে নামতেই আকার দেখি, যাতে বিশাল ফাইল মেমরি না ভরে
            $opts['progress'] = function ($total, $done) {
                if ($done > 10 * 1024 * 1024) {
                    throw new \RuntimeException('The response is larger than 10 MB.');
                }
            };

            if ($pin && defined('CURLOPT_RESOLVE')) {
                $ip = str_contains($pin['ip'], ':') ? '[' . $pin['ip'] . ']' : $pin['ip'];
                $opts['curl'] = $options['curl'] ?? [];
                $opts['curl'][CURLOPT_RESOLVE] = [$pin['host'] . ':' . $pin['port'] . ':' . $ip];
            }

            $response = Http::timeout($timeout)
                ->withHeaders($headers + ['User-Agent' => 'NewsFlowBot/1.0'])
                ->withOptions($opts)
                ->get($current);

            $location = (string) $response->header('Location');

            if (!in_array($response->status(), self::REDIRECT_CODES, true) || $location === '') {
                return $response;
            }

            if ($hop >= self::MAX_REDIRECTS) {
                throw new \RuntimeException('ঠিকানাটি অনেকবার অন্য জায়গায় পাঠিয়ে দিচ্ছে (redirect)।');
            }

            $current = self::resolveLocation($current, $location);
        }
    }

    public static function assertPublic(string $url): ?array
    {
        $parts = parse_url($url);

        if ($parts === false) {
            throw new \InvalidArgumentException('ঠিকানাটি সঠিক http বা https ঠিকানা নয়।');
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(trim($parts['host'] ?? '', '[]'));

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new \InvalidArgumentException('ঠিকানাটি সঠিক http বা https ঠিকানা নয়।');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new \InvalidArgumentException('ঠিকানায় ইউজারনেম বা পাসওয়ার্ড দেওয়া যাবে না।');
        }

        // লোকাল টেস্টে .env দিয়ে খুলে রাখা যায়
        if (config('newsflow.allow_private_urls')) {
            return null;
        }

        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        $allowed = (array) config('newsflow.allowed_ports', [80, 443]);

        if (!in_array($port, $allowed, true)) {
            throw new \InvalidArgumentException('এই পোর্ট অনুমোদিত নয়। শুধু ' . implode(', ', $allowed) . ' পোর্ট চলবে।');
        }

        $isLiteral = (bool) filter_var($host, FILTER_VALIDATE_IP);
        $ips = $isLiteral ? [$host] : self::resolve($host);

        if (!$ips) {
            throw new \InvalidArgumentException('ঠিকানাটির সার্ভার খুঁজে পাওয়া যায়নি।');
        }

        // একটাও ভেতরের/রিজার্ভ ঠিকানা থাকলে পুরোটাই বাতিল
        foreach ($ips as $ip) {
            if (!self::isPublicIp($ip)) {
                throw new \InvalidArgumentException('ভেতরের নেটওয়ার্কের ঠিকানা অনুমোদিত নয়।');
            }
        }

        if ($isLiteral) {
            return null;
        }

        // IPv4 থাকলে সেটাই পিন করি
        $pick = $ips[0];
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $pick = $ip;
                break;
            }
        }

        return ['host' => $host, 'port' => $port, 'ip' => $pick];
    }

    private static function resolve(string $host): array
    {
        $ips = [];

        $v4 = @gethostbynamel($host);
        if (is_array($v4)) {
            $ips = $v4;
        }

        $v6 = @dns_get_record($host, DNS_AAAA);
        if (is_array($v6)) {
            foreach ($v6 as $record) {
                if (!empty($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        return array_values(array_unique($ips));
    }

    private static function isPublicIp(string $ip): bool
    {
        // IPv4-mapped IPv6 (যেমন ::ffff:127.0.0.1) হলে ভেতরের IPv4 দেখি
        $bin = @inet_pton($ip);
        if ($bin !== false && strlen($bin) === 16 && substr($bin, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            $ip = (string) inet_ntop(substr($bin, 12));
        }

        $ok = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if ($ok === false) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $long = ip2long($ip);
            foreach (self::EXTRA_BLOCKED_V4 as $cidr) {
                [$net, $bits] = explode('/', $cidr);
                $mask = -1 << (32 - (int) $bits);
                if ((ip2long($net) & $mask) === ($long & $mask)) {
                    return false;
                }
            }
        }

        return true;
    }

    private static function resolveLocation(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        // http/https ছাড়া অন্য স্কিম (ftp:, file: ইত্যাদি) হলে বাতিল
        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $location)) {
            throw new \InvalidArgumentException('redirect-এর ঠিকানা সঠিক http বা https নয়।');
        }

        $b = parse_url($base);
        $origin = $b['scheme'] . '://' . $b['host'] . (isset($b['port']) ? ':' . $b['port'] : '');

        if (str_starts_with($location, '//')) {
            return $b['scheme'] . ':' . $location;
        }

        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }

        $path = $b['path'] ?? '/';
        $dir = substr($path, 0, strrpos($path, '/') + 1);

        return $origin . $dir . $location;
    }
}
