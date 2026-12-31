<?php

namespace App\Support;

class Redact
{
    // লগ বা পাতায় দেখানোর আগে টোকেন/সিক্রেট মুছে দেয়
    public static function secrets(string $text): string
    {
        $text = preg_replace('/\b(access_token|client_secret|fb_exchange_token|input_token)=[^&\s"\']+/i', '$1=***', $text);
        $text = preg_replace('/\bbot\d+:[A-Za-z0-9_-]+/', 'bot***', $text);
        $text = preg_replace('/(Bearer\s+)[A-Za-z0-9._~+\/-]+=*/i', '$1***', $text);

        return $text;
    }
}
