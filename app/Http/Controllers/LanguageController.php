<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;

class LanguageController extends Controller
{
    public function switch(string $locale)
    {
        abort_unless(in_array($locale, SetLocale::LOCALES, true), 404);

        return back(fallback: '/')->withCookie(cookie('lang', $locale, 60 * 24 * 365));
    }
}
