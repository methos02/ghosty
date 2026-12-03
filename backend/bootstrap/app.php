<?php

use App\Exceptions\ExpireAuthCookiesOnUnauthenticated;
use App\Http\Middleware\AddReleaseVersionHeaderMiddleware;
use App\Http\Middleware\DevAccessGateMiddleware;
use App\Http\Middleware\SetRequestLocaleMiddleware;
use App\Http\Middleware\VerifyRequestOriginMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16']);
        $middleware->encryptCookies(except: ['ghosty_token', 'ghosty_session', 'ghosty_dev_access']);
        $middleware->api(prepend: [VerifyRequestOriginMiddleware::class, SetRequestLocaleMiddleware::class]);
        $middleware->api(append: [DevAccessGateMiddleware::class, AddReleaseVersionHeaderMiddleware::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(new ExpireAuthCookiesOnUnauthenticated);
    })
    ->create();
