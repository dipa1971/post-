<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TrialGuard
{
    public const DAYS = 7;

    // একই ইনবক্সের সব রূপ এক করে: Gmail-এ ডট ও +tag বাদ, অন্য ডোমেইনে শুধু +tag বাদ
    public static function normalizeEmail(string $email): string
    {
        $email = strtolower(trim($email));
        $at = strrpos($email, '@');

        if ($at === false) {
            return $email;
        }

        $local = substr($email, 0, $at);
        $domain = substr($email, $at + 1);
        $local = explode('+', $local, 2)[0];

        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            $local = str_replace('.', '', $local);
            $domain = 'gmail.com';
        }

        return $local . '@' . $domain;
    }

    // https://www.example.com/news থেকে example.com
    public static function normalizeHost(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return (string) preg_replace('/^www\./', '', $host);
    }

    public static function isDisposable(string $email): bool
    {
        $at = strrpos($email, '@');
        $domain = $at === false ? '' : strtolower(substr($email, $at + 1));

        return in_array($domain, (array) config('newsflow.blocked_email_domains', []), true);
    }

    private static function key(string $value): string
    {
        return hash('sha256', $value);
    }

    /**
     * নতুন সাইটের ট্রায়াল কবে শেষ হবে তা ফেরত দেয়।
     * ভবিষ্যতের সময় = ট্রায়াল পাচ্ছে। এখনকার সময় = ট্রায়াল আগেই নেওয়া হয়ে গেছে।
     */
    public static function trialEndsAt(User $user, string $url): Carbon
    {
        $now = now();
        $end = $now->copy()->addDays(self::DAYS);
        $hostKey = self::key(self::normalizeHost($url));
        $emailKey = self::key($user->email_normalized ?: self::normalizeEmail($user->email));

        $base = [
            'user_id' => $user->id,
            'claimed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        // ১) এই ওয়েবসাইট-ডোমেইন আগে কেউ নিয়েছে?
        $newDomain = DB::table('trial_claims')->insertOrIgnore($base + [
            'type' => 'domain', 'key_hash' => $hostKey, 'trial_ends_at' => $end,
        ]);

        if ($newDomain === 0) {
            // একই ইউজার সাইট মুছে আবার যোগ করলে শুধু বাকি মেয়াদ পায়, নতুন ট্রায়াল নয়
            $old = DB::table('trial_claims')
                ->where('type', 'domain')
                ->where('key_hash', $hostKey)
                ->where('user_id', $user->id)
                ->value('trial_ends_at');
            $old = $old ? Carbon::parse($old) : null;

            return ($old && $old->isFuture()) ? $old : $now;
        }

        // ২) এই ইমেইল আগে ট্রায়াল নিয়েছে?
        $newEmail = DB::table('trial_claims')->insertOrIgnore($base + [
            'type' => 'email', 'key_hash' => $emailKey, 'trial_ends_at' => $end,
        ]);

        if ($newEmail === 0) {
            // ইমেইল আগেই ব্যবহার হয়েছে, তাই এই ডোমেইনের ট্রায়াল শুরুতেই শেষ
            DB::table('trial_claims')
                ->where('type', 'domain')
                ->where('key_hash', $hostKey)
                ->update(['trial_ends_at' => $now]);

            return $now;
        }

        return $end;
    }
}
