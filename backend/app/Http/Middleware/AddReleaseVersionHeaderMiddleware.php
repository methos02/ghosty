<?php

namespace App\Http\Middleware;

use App\Helpers\ReleaseVersionHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @see memory-bank/decisions/ADR-22-hebergement-sur-un-vps-unique.md
 */
final class AddReleaseVersionHeaderMiddleware
{
    public const HEADER = 'X-App-Version';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $version = ReleaseVersionHelper::current();

        if ($version !== null) {
            $response->headers->set(self::HEADER, $version);
        }

        return $response;
    }
}
