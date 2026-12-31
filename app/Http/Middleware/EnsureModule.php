<?php

namespace App\Http\Middleware;

use App\Models\Site;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// সাইটটি যে সিস্টেম কেনেনি, সেটার পাতায় ঢুকতে দেয় না।
// ব্যবহার: ->middleware('module:cards') বা ->middleware('module:ai')
class EnsureModule
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $site = $request->route('site');

        if ($site instanceof Site) {
            $column = $module === 'ai' ? 'has_ai' : 'has_cards';

            if (!$site->{$column}) {
                return response()->view('sites.locked', ['site' => $site, 'module' => $module], 403);
            }
        }

        return $next($request);
    }
}
