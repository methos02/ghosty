<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;

/**
 * @see memory-bank/decisions/ADR-25-langue-neerlandaise.md
 */
final class SetRequestLocaleMiddleware
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var list<string> $locales */
        $locales = Config::array('ghosty.locales');

        App::setLocale($request->getPreferredLanguage($locales) ?? Config::string('app.fallback_locale'));

        return $next($request);
    }
}
