<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages seen while signed in contain personal data: never let a browser or shared cache keep
 * them. Public pages differ by language, so caches must keep one copy per language.
 */
class SiteResponseHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->user()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }
        $response->headers->set('Vary', 'Accept-Language, Cookie', false);

        return $response;
    }
}
