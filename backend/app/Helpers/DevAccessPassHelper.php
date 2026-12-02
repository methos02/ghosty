<?php

namespace App\Helpers;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

/**
 * @see memory-bank/decisions/ADR-24-dev-reserve-aux-admins.md
 */
final class DevAccessPassHelper
{
    public static function make(): SymfonyCookie
    {
        $settings = TokenCookieSettingsHelper::fromConfig();
        $lifetimeMinutes = Config::integer('ghosty.access.pass_lifetime_minutes');

        return Cookie::make(
            name: self::cookieName(),
            value: Crypt::encryptString((string) now()->addMinutes($lifetimeMinutes)->timestamp),
            minutes: $lifetimeMinutes,
            path: $settings->path,
            domain: $settings->domain,
            secure: $settings->secure,
            httpOnly: true,
            sameSite: $settings->sameSite,
        );
    }

    public static function hasValidPass(Request $request): bool
    {
        $pass = $request->cookie(self::cookieName());

        if (! is_string($pass) || $pass === '') {
            return false;
        }

        try {
            $expiresAt = (int) Crypt::decryptString($pass);
        } catch (DecryptException) {
            return false;
        }

        return $expiresAt > now()->timestamp;
    }

    public static function cookieName(): string
    {
        return Config::string('ghosty.access.pass_cookie');
    }
}
