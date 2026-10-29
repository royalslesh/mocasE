<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            '/mocas/*',
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\AntiIntrusionFirewall::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\CheckSchoolStatus::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        $middleware->alias([
            'role'           => \App\Http\Middleware\RoleMiddleware::class,
            'school.active'  => \App\Http\Middleware\CheckSchoolStatus::class,
            'consent'        => \App\Http\Middleware\CheckSuperAdminConsent::class,
            'school.isolate' => \App\Http\Middleware\EnsureSchoolIsolation::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
