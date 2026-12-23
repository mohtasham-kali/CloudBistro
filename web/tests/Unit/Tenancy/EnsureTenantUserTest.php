<?php

namespace Tests\Unit\Tenancy;

use App\Http\Middleware\EnsureTenantUser;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EnsureTenantUserTest extends TestCase
{
    public function test_user_from_current_tenant_is_allowed(): void
    {
        $tenant = new Tenant();
        $tenant->id = 7;

        $user = new User();
        $user->tenant_id = 7;

        $request = Request::create('/api/private', 'GET');
        $request->attributes->set('tenant', $tenant);
        $request->setUserResolver(fn () => $user);

        $response = (new EnsureTenantUser())->handle($request, fn () => new Response('allowed'));

        $this->assertSame('allowed', $response->getContent());
    }

    public function test_user_from_another_tenant_is_rejected_without_disclosing_identity(): void
    {
        $tenant = new Tenant();
        $tenant->id = 7;

        $user = new User();
        $user->tenant_id = 8;

        $request = Request::create('/api/private', 'GET');
        $request->attributes->set('tenant', $tenant);
        $request->setUserResolver(fn () => $user);

        $this->expectException(NotFoundHttpException::class);
        (new EnsureTenantUser())->handle($request, fn () => new Response('must not run'));
    }

    public function test_unassigned_legacy_user_is_rejected_until_tenant_backfill(): void
    {
        $tenant = new Tenant();
        $tenant->id = 7;

        $user = new User();
        $user->tenant_id = null;

        $request = Request::create('/api/private', 'GET');
        $request->attributes->set('tenant', $tenant);
        $request->setUserResolver(fn () => $user);

        $this->expectException(NotFoundHttpException::class);
        (new EnsureTenantUser())->handle($request, fn () => new Response('must not run'));
    }
}
