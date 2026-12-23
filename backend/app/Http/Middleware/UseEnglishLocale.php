<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The staff admin panel is English only (owner decision, Dec 2026). The Seller Hub keeps the
 * English / Arabic choice (SetAdminLocale). Registered as persistent panel middleware so
 * Livewire requests stay in English too, whatever language the staff member last chose elsewhere.
 */
class UseEnglishLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale('en');

        return $next($request);
    }
}
