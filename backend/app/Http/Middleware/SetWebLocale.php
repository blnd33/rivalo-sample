<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Website language (decision D8: English, Arabic right to left, Kurdish Kurmanji). In order:
 * a `?lang=` on a shared link, the signed-in player's setting, the language cookie, then the
 * browser's languages. A `?lang=` choice is remembered in the cookie for later visits.
 */
class SetWebLocale
{
    public const COOKIE = 'rivalo_locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = self::resolve($request);
        app()->setLocale($locale);

        $fromLink = $request->query('lang');
        if (is_string($fromLink) && in_array($fromLink, Locales::APP, true) && $request->cookie(self::COOKIE) !== $fromLink) {
            Cookie::queue(self::COOKIE, $fromLink, 60 * 24 * 365);
        }

        View::share('siteLocale', $locale);
        View::share('siteDir', Locales::isRtl($locale) ? 'rtl' : 'ltr');

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    public static function resolve(Request $request): string
    {
        $candidates = [
            $request->query('lang'),
            $request->user()?->locale,
            $request->cookie(self::COOKIE),
        ];
        foreach ($candidates as $candidate) {
            if (is_string($candidate) && in_array($candidate, Locales::APP, true)) {
                return $candidate;
            }
        }

        return Locales::fromAcceptLanguage($request->header('Accept-Language'));
    }
}
