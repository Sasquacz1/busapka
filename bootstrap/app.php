<?php

use App\Http\Middleware\EnforceAbsoluteSessionTimeout;
use App\Http\Middleware\EnsureSecondFactor;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // PHP-FPM dostaje adres klienta od nginx (realip z Cloudflare), więc aplikacja
        // NIE ufa nagłówkom X-Forwarded-* od nikogo.
        $middleware->trustProxies(at: []);

        $middleware->web(append: [
            SecurityHeaders::class,
            EnsureUserIsActive::class,
            EnforceAbsoluteSessionTimeout::class,
        ]);

        // Zmiana hasła unieważnia sesje na innych urządzeniach.
        $middleware->authenticateSessions();

        $middleware->alias([
            '2fa' => EnsureSecondFactor::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'csp-report',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Te pola nigdy nie wracają do formularza po błędzie walidacji.
        $exceptions->dontFlash([
            'current_password',
            'password',
            'password_confirmation',
            'code',
            'recovery_code',
        ]);
    })->create();
