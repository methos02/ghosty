<?php

namespace App\Http\Middleware;

use App\Helpers\DevAccessPassHelper;
use App\Repositories\UserRepository;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @see memory-bank/decisions/ADR-24-dev-reserve-aux-admins.md
 */
final class DevAccessGateMiddleware
{
    public function __construct(
        private readonly UserRepository $usersR
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Config::boolean('ghosty.access.admins_only') || $request->routeIs('auth.logout')) {
            return $next($request);
        }

        if ($request->routeIs('auth.login')) {
            return $this->login($request, $next);
        }

        if (! DevAccessPassHelper::hasValidPass($request)) {
            abort(403, __('security.admins_only'));
        }

        return $this->withRenewedPass($next($request));
    }

    /**
     * @param  Closure(Request): Response  $next
     */
    private function login(Request $request, Closure $next): Response
    {
        if (! DevAccessPassHelper::hasValidPass($request) && ! $this->isAdminIdentifier($request)) {
            throw ValidationException::withMessages([
                'identifier' => [__('security.admins_only')],
            ]);
        }

        $response = $next($request);

        if (! $response->isSuccessful()) {
            return $response;
        }

        return $this->withRenewedPass($response);
    }

    private function isAdminIdentifier(Request $request): bool
    {
        $user = $this->usersR->findByEmailOrUsername($request->string('identifier')->toString());

        return $user?->isAdmin() === true;
    }

    private function withRenewedPass(Response $response): Response
    {
        $response->headers->setCookie(DevAccessPassHelper::make());

        return $response;
    }
}
