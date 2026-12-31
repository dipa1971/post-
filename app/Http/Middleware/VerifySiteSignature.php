<?php

namespace App\Http\Middleware;

use App\Models\Site;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifySiteSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $siteKey = (string) $request->header('X-NF-Site');
        $time = (string) $request->header('X-NF-Time');
        $sign = strtolower((string) $request->header('X-NF-Sign'));

        if ($siteKey === '' || $sign === '' || !ctype_digit($time)) {
            return $this->deny(__('The request signature is missing or incomplete.'));
        }

        if (abs(now()->timestamp - (int) $time) > 300) {
            return $this->deny(__('The request is more than 5 minutes old, or the site clock is wrong.'));
        }

        $site = Site::where('site_key', $siteKey)->first();

        $secret = $site ? (string) $site->secret : 'x';
        $expected = hash_hmac('sha256', $time . "\n" . $request->getContent(), $secret);

        if (!$site || !hash_equals($expected, $sign)) {
            return $this->deny(__('The site ID or secret key does not match.'));
        }

        $request->attributes->set('site', $site);

        return $next($request);
    }

    private function deny(string $message): Response
    {
        return response()->json(['ok' => false, 'message' => $message], 401);
    }
}
