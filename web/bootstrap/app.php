<?php

use App\Http\Middleware\ApiKeyMiddleware;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\Installed;
use App\Http\Middleware\localization;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\VerifyEmail;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\EnsureTenantUser;
use App\Http\Middleware\EnsurePlatformHost;
use Illuminate\Auth\Middleware\AuthenticateWithBasicAuth;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Validation\UnauthorizedException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))) ?: null,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );
        $middleware->append([]);
        $middleware->validateCsrfTokens(
            except: [
                '/payment/sslcommerz/*',
                '/payment/paytm/*',
                '/payment/cashfree/*',
                '/payment/phonepe/*',
                '/payment/iyzico/*',
                '/payment/pesapal/*',
            ]
        );
        $middleware->alias([
            'auth' => Authenticate::class,
            'auth.basic' => AuthenticateWithBasicAuth::class,
            'auth.session' => AuthenticateSession::class,
            'cache.headers' => SetCacheHeaders::class,
            'can' => Authorize::class,
            'guest' => RedirectIfAuthenticated::class,
            'password.confirm' => RequirePassword::class,
            'signed' => ValidateSignature::class,
            'throttle' => ThrottleRequests::class,
            'verified' => EnsureEmailIsVerified::class,
            'apiKey' => ApiKeyMiddleware::class,
            'verify.api' => VerifyEmail::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'localization' => localization::class,
            'installed' => Installed::class,
            'tenant.resolve' => ResolveTenant::class,
            'tenant.user' => EnsureTenantUser::class,
            'platform.admin' => \App\Http\Middleware\EnsureActivePlatformAdmin::class,
            'platform.host' => EnsurePlatformHost::class,
            'tenant.feature' => \App\Http\Middleware\EnsureTenantFeature::class,
        ]);
        // Resolve tenant context before tenant-scoped implicit model binding.
        // Preserve Laravel's default middleware priority list and insert only
        // the tenant-specific ordering constraints.
        $middleware->prependToPriorityList(ResolveTenant::class, ApiKeyMiddleware::class);
        $middleware->prependToPriorityList(ApiKeyMiddleware::class, Installed::class);
        $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\SubstituteBindings::class, ResolveTenant::class);
        $middleware->appendToPriorityList(ResolveTenant::class, localization::class);
        $middleware->appendToPriorityList(
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            EnsureTenantUser::class
        );

        // Do not throttle every browser page and asset by IP. Keep a generous
        // API ceiling while sensitive endpoints apply their own tighter limits.
        $middleware->api(append: [
            ThrottleRequests::class.':600,1',
        ]);
    })
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['prefix' => 'api', 'middleware' => ['auth:sanctum']],
    )
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->renderable(function (Throwable $e, Request $request) {
            if ($e instanceof TokenMismatchException && !$request->expectsJson()) {
                $loginRoute = str_starts_with($request->path(), 'platform/') || $request->is('login/admin')
                    ? 'platform.login.admin'
                    : 'restaurant.login';

                return redirect()->route($loginRoute)->with('error', 'Your session expired. Please sign in again.');
            }

            if ($e instanceof HttpException && $e->getStatusCode() === 429 && !$request->expectsJson()) {
                return redirect()->back()->with('error', 'Too many requests. Please wait a moment and try again.');
            }

            if ($request->expectsJson()) {
                if ($e instanceof UnauthorizedException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'User does not have the right permissions.',
                    ], 403);
                }

                if ($e instanceof ModelNotFoundException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No query results for model.',
                    ], 404);
                }

                if ($e instanceof MethodNotAllowedHttpException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Method not supported for the route.',
                    ], 405);
                }

                if ($e instanceof NotFoundHttpException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The specified URL cannot be found.',
                    ], 404);
                }

                if ($e instanceof HttpException) {
                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage() ?: 'HTTP error.',
                    ], $e->getStatusCode());
                }

                if ($e instanceof QueryException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'A database error occurred.',
                        'error' => config('app.debug') ? $e->getMessage() : null,
                    ], 422);
                }
            }
        });
    })->create();
