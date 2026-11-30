<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;

/**
 * @see memory-bank/decisions/ADR-04-token-en-cookie-httponly.md
 */
final class VerifyRequestOriginMiddleware
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->getMethod(), self::SAFE_METHODS, true)) {
            return $next($request);
        }

        $origin = $this->requestOrigin($request);

        if ($origin === null || $this->isAllowed($origin)) {
            return $next($request);
        }

        abort(403, __('security.foreign_origin'));
    }

    private function requestOrigin(Request $request): ?string
    {
        $origin = $request->headers->get('Origin');

        if (is_string($origin) && $origin !== '') {
            return $origin;
        }

        $referer = $request->headers->get('Referer');

        if (! is_string($referer) || $referer === '') {
            return null;
        }

        return $this->originOfUrl($referer);
    }

    private function originOfUrl(string $url): string
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT);

        if (! is_string($scheme) || ! is_string($host)) {
            return $url;
        }

        if (! is_int($port)) {
            return $scheme.'://'.$host;
        }

        return $scheme.'://'.$host.':'.$port;
    }

    private function isAllowed(string $origin): bool
    {
        $normalizedOrigin = strtolower(rtrim($origin, '/'));

        foreach (Config::array('cors.allowed_origins') as $allowedOrigin) {
            if (! is_string($allowedOrigin)) {
                continue;
            }

            if ($allowedOrigin === '*' || strtolower(rtrim($allowedOrigin, '/')) === $normalizedOrigin) {
                return true;
            }
        }

        foreach (Config::array('cors.allowed_origins_patterns') as $allowedPattern) {
            if (is_string($allowedPattern) && preg_match($allowedPattern, $origin) === 1) {
                return true;
            }
        }

        return false;
    }
}
