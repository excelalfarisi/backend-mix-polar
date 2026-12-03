<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\EnsurePolarRoleModuleAccess;
use App\Http\Middleware\EnsureActivePolarAccount;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust the local ngrok agent so Laravel honors X-Forwarded-Proto/Host.
        // Keep this wildcard for local development only. Configure explicit trusted proxy IPs in production.
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'polar.role.access' => EnsurePolarRoleModuleAccess::class,
        ]);
        // Blocked/inactive accounts are logged out on every authenticated web request.
        $middleware->appendToGroup('web', EnsureActivePolarAccount::class);

        // Only Midtrans server-to-server notifications bypass CSRF; signatures are verified in controller.
        $middleware->preventRequestForgery(except: ['midtrans/notification']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
