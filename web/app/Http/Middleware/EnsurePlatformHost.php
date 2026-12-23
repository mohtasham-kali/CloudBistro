<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EnsurePlatformHost
{
    public function handle(Request $request, Closure $next)
    {
        $normalizeHost = static fn (string $value): string => strtolower(preg_replace('/^www\\./', '', rtrim($value, '.')));
        $host = $normalizeHost($request->getHost());
        $allowed = config('tenancy.platform_hosts', []);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($appHost) && $appHost !== '') {
            $allowed[] = $appHost;
        }
        if (app()->environment('local', 'testing')) {
            $allowed = array_merge($allowed, ['localhost', '127.0.0.1', '::1']);
        }
        $allowed = array_map(static fn ($value) => $normalizeHost((string) $value), $allowed);
        if (!in_array($host, $allowed, true)) {
            throw new NotFoundHttpException('The requested resource is unavailable.');
        }
        return $next($request);
    }
}
