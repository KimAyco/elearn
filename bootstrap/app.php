<?php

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
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));

        $middleware->alias([
            'local.only' => \App\Http\Middleware\AllowOnlyLocalEnvironment::class,
            'superadmin.auth' => \App\Http\Middleware\EnsureSuperAdminAuthenticated::class,
            'tenant.context' => \App\Http\Middleware\EnsureTenantContext::class,
            'tenant.permission' => \App\Http\Middleware\EnsureTenantPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
