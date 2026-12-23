<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EnsureTenantUser
{
    public function handle(Request $request, Closure $next)
    {
        $tenant = $request->attributes->get('tenant');
        $user = $request->user();

        if (
            !$tenant instanceof Tenant
            || $user === null
            || $user->tenant_id === null
            || (int) $user->tenant_id !== (int) $tenant->getKey()
        ) {
            // Deliberately avoid revealing whether a user exists in another tenant.
            throw new NotFoundHttpException('The requested resource is unavailable.');
        }

        return $next($request);
    }
}
