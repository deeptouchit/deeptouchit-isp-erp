<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('owner', 'owner/*')) {
                return route('owner.login');
            }

            if ($request->is('admin', 'admin/*')) {
                return route('tenant.login');
            }

            return route('customer.portal.login');
        });
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'webhooks/*',
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\ResolveTenantFromHost::class,
            \App\Http\Middleware\EnforceSecurityPolicy::class,
            \App\Http\Middleware\EnsureTwoFactorAndPasswordFresh::class,
            \App\Http\Middleware\CheckSaasMaintenanceMode::class,
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\CheckTenantSubscription::class,
        ]);
        $middleware->alias([
            'permission' => \App\Http\Middleware\CheckTenantPermission::class,
            'role' => \App\Http\Middleware\CheckTenantRole::class,
            'owner.capability' => \App\Http\Middleware\EnsureOwnerCapability::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['secret', 'community', 'portal_password', 'portal_password_confirmation', 'token', 'signature', 'version']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Resource Not Found'], 404);
            }
            return response()->view('errors.404', [], 404);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Forbidden Access'], 403);
            }
            return response()->view('errors.403', [], 403);
        });
    })->create();
