<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Locale priority: the signed-in user's saved locale, then the session (guests), then the default.
 * Only locales listed in config/blobworld.php are accepted.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('blobworld.locales');

        $candidates = [$request->user()?->locale, $request->session()->get('locale')];
        $locale = collect($candidates)->first(fn ($candidate) => in_array($candidate, $supported, true))
            ?? $supported[0];

        App::setLocale($locale);

        return $next($request);
    }
}
