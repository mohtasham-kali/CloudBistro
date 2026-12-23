<?php

namespace Tests\Feature;

use App\Http\Requests\CurrencyRequest;
use App\Http\Requests\LanguageRequest;
use App\Http\Requests\LanguageFileTextGetRequest;
use App\Models\Language;
use App\Models\Tenant;
use App\Services\CurrencyService;
use App\Services\LanguageService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Mockery;
use Tests\TestCase;

class TenantCatalogBoundaryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $context = Mockery::mock(TenantContext::class);
        $context->shouldReceive('current')->andReturn(new Tenant());
        $this->app->instance(TenantContext::class, $context);
    }

    public function test_restaurant_context_cannot_create_global_currency_catalog_entries(): void
    {
        $this->expectException(AuthorizationException::class);

        (new CurrencyService())->store(Mockery::mock(CurrencyRequest::class));
    }

    public function test_restaurant_context_cannot_create_global_language_catalog_entries(): void
    {
        $this->expectException(AuthorizationException::class);

        (new LanguageService())->store(Mockery::mock(LanguageRequest::class));
    }

    public function test_missing_tenant_context_does_not_grant_global_catalog_access(): void
    {
        $context = Mockery::mock(TenantContext::class);
        $context->shouldReceive('current')->andReturnNull();
        $this->app->instance(TenantContext::class, $context);

        $guard = Mockery::mock(\Illuminate\Contracts\Auth\Guard::class);
        $guard->shouldReceive('user')->twice()->andReturnNull();
        \Illuminate\Support\Facades\Auth::shouldReceive('guard')
            ->twice()->with('platform_admin')->andReturn($guard);

        try {
            (new CurrencyService())->store(Mockery::mock(CurrencyRequest::class));
            $this->fail('Currency catalogue writes must require an active Super Admin.');
        } catch (AuthorizationException) {
            // Expected: an empty tenant context is not proof of platform identity.
        }

        $this->expectException(AuthorizationException::class);
        (new LanguageService())->store(Mockery::mock(LanguageRequest::class));
    }

    public function test_language_catalogue_file_list_requires_platform_administrator(): void
    {
        $context = Mockery::mock(TenantContext::class);
        $context->shouldReceive('current')->andReturnNull();
        $this->app->instance(TenantContext::class, $context);

        $guard = Mockery::mock(\Illuminate\Contracts\Auth\Guard::class);
        $guard->shouldReceive('user')->once()->andReturnNull();
        \Illuminate\Support\Facades\Auth::shouldReceive('guard')
            ->once()->with('platform_admin')->andReturn($guard);

        $this->expectException(AuthorizationException::class);
        (new LanguageService())->fileList(Mockery::mock(Language::class));
    }

    public function test_language_catalogue_file_text_requires_platform_administrator(): void
    {
        $context = Mockery::mock(TenantContext::class);
        $context->shouldReceive('current')->andReturnNull();
        $this->app->instance(TenantContext::class, $context);

        $guard = Mockery::mock(\Illuminate\Contracts\Auth\Guard::class);
        $guard->shouldReceive('user')->once()->andReturnNull();
        \Illuminate\Support\Facades\Auth::shouldReceive('guard')
            ->once()->with('platform_admin')->andReturn($guard);

        $this->expectException(AuthorizationException::class);
        (new LanguageService())->fileText(Mockery::mock(LanguageFileTextGetRequest::class));
    }

}
