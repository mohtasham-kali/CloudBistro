<?php

namespace Tests\Feature\Tenancy;

use App\Http\Middleware\EnsurePlatformHost;
use App\Http\Middleware\ResolveTenant;
use App\Models\Tenant;
use App\Models\TenantAppInstallation;
use App\Models\TenantDomain;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class TenantDomainRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_platform_subdomain_resolves_without_custom_domain_entitlement(): void
    {
        config(['tenancy.root_domain'=>'cloudbistro.test']);
        $tenant=Tenant::create(['name'=>'Cafe','slug'=>'cafe','status'=>Tenant::STATUS_ACTIVE]);
        TenantDomain::create(['tenant_id'=>$tenant->id,'domain'=>'cafe.cloudbistro.test','domain_type'=>TenantDomain::TYPE_PLATFORM_SUBDOMAIN,'status'=>TenantDomain::STATUS_VERIFIED,'verified_at'=>now()]);
        $request=Request::create('https://cafe.cloudbistro.test/','GET');
        $response=app(ResolveTenant::class)->handle($request,fn()=>response()->json(['tenant_id'=>app(TenantContext::class)->id()]));
        $this->assertSame($tenant->id,$response->getData()->tenant_id);
        $this->assertNull(app(TenantContext::class)->current());
    }

    public function test_canonical_api_path_selects_tenant_on_platform_host(): void
    {
        config(['tenancy.platform_hosts'=>['app.cloudbistro.test']]);
        $tenant=Tenant::create(['name'=>'Path Cafe','slug'=>'path-cafe','status'=>Tenant::STATUS_ACTIVE]);
        $route=Route::get('/_tenant-api-test/{tenantIdentifier}',fn()=>null);
        $request=Request::create('https://app.cloudbistro.test/_tenant-api-test/'.$tenant->public_id,'GET');
        $route->bind($request);$request->setRouteResolver(fn()=>$route);
        $response=app(ResolveTenant::class)->handle($request,fn()=>response()->json(['tenant_id'=>app(TenantContext::class)->id()]));
        $this->assertSame($tenant->id,$response->getData()->tenant_id);
        $this->assertNull(app(TenantContext::class)->current());
    }

    public function test_path_identity_conflicting_with_installation_is_rejected(): void
    {
        config(['tenancy.platform_hosts'=>['app.cloudbistro.test']]);
        $a=Tenant::create(['name'=>'A','slug'=>'tenant-a','status'=>Tenant::STATUS_ACTIVE]);
        $b=Tenant::create(['name'=>'B','slug'=>'tenant-b','status'=>Tenant::STATUS_ACTIVE]);
        $installation=TenantAppInstallation::create(['tenant_id'=>$b->id,'app_type'=>'customer','platform'=>'android','bundle_identifier'=>'test.tenant.b','status'=>'active']);
        $route=Route::get('/_tenant-api-test/{tenantIdentifier}',fn()=>null);
        $request=Request::create('https://app.cloudbistro.test/_tenant-api-test/'.$a->public_id,'GET');
        $request->headers->set('X-Tenant-Installation',$installation->public_id);
        $route->bind($request);$request->setRouteResolver(fn()=>$route);
        $this->expectException(NotFoundHttpException::class);
        app(ResolveTenant::class)->handle($request,fn()=>response('unexpected'));
    }

    public function test_platform_routes_are_not_available_on_customer_domains(): void
    {
        config(['tenancy.platform_hosts'=>['app.cloudbistro.test']]);
        $this->expectException(NotFoundHttpException::class);
        app(EnsurePlatformHost::class)->handle(Request::create('https://restaurant.example.test/platform','GET'),fn()=>response('unexpected'));
    }

    public function test_canonical_tenant_api_surface_is_registered(): void
    {
        $uris=[];
        foreach(app('router')->getRoutes() as $route){$uris[]=$route->uri();}
        $this->assertContains('api/restaurant/{tenantIdentifier}/frontend/setting',$uris);
        $this->assertContains('api/frontend/setting',$uris);
    }

    public function test_pending_and_unknown_domains_fail_closed(): void
    {
        $tenant=Tenant::create(['name'=>'Pending Cafe','slug'=>'pending-cafe','status'=>Tenant::STATUS_ACTIVE]);
        TenantDomain::create(['tenant_id'=>$tenant->id,'domain'=>'pending.example.test','status'=>TenantDomain::STATUS_PENDING]);
        try {
            app(ResolveTenant::class)->handle(Request::create('https://pending.example.test/'),fn()=>response('unexpected'));
            $this->fail('Pending domains must not resolve.');
        } catch(NotFoundHttpException) {
            $this->assertNull(app(TenantContext::class)->current());
        }
        try {
            app(ResolveTenant::class)->handle(Request::create('https://unknown.example.test/'),fn()=>response('unexpected'));
            $this->fail('Unknown domains must not resolve.');
        } catch(NotFoundHttpException) {
            $this->assertNull(app(TenantContext::class)->current());
        }
    }
}
