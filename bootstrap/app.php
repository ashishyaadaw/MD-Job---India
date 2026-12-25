<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureOnboarded;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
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
        $middleware->web(append: [
            SetLocale::class,
            EnsureAccountActive::class,
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'onboarded' => EnsureOnboarded::class,
            'role' => EnsureRole::class,
            'staff' => EnsureStaff::class,
        ]);

        // Locale preference is read before the session exists for guests.
        $middleware->encryptCookies(except: ['locale']);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*')
            ? route('admin.login')
            : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isStaff()
            ? route('admin.dashboard')
            : route('home'));

        // Behind a load balancer, set TRUSTED_PROXIES to its address range.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES') ? explode(',', (string) env('TRUSTED_PROXIES')) : null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Never echo internals in JSON error responses outside debug mode.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('health/*') || $request->expectsJson());
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'code']);
    })->create();
