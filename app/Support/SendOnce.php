<?php

namespace App\Support;

use App\Services\PublishException;
use Illuminate\Http\Client\ConnectionException;

// পোস্ট পাঠানোর পর উত্তর না এলে বোঝা যায় না পোস্টটা গেছে কি না।
// তখন নিজে থেকে আবার পাঠাই না, মানুষকে দেখে নিতে বলি।
class SendOnce
{
    public static function run(\Closure $send): mixed
    {
        try {
            return $send();
        } catch (ConnectionException $e) {
            if (self::mayHaveArrived($e->getMessage())) {
                throw new PublishException(
                    __('No reply came back, so the post may already be published. Check the page before sending again.'),
                    false,
                    false
                );
            }

            throw $e;   // সংযোগই হয়নি: আগের মতো পরে আবার চেষ্টা হবে
        }
    }

    private static function mayHaveArrived(string $error): bool
    {
        // 28 = সময় শেষ, 52 = ফাঁকা উত্তর, 55/56 = মাঝপথে সংযোগ কাটা
        if (!preg_match('/cURL error (28|52|55|56)\b/', $error)) {
            return false;
        }

        return !preg_match('/(Connection timed out|Resolving timed out|Failed to connect|CONNECT tunnel)/i', $error);
    }
}
