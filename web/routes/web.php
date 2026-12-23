<?php

// Production release promotion trigger; no route behavior change.
use App\Http\Controllers\Frontend\PaymentController;
use App\Http\Controllers\Frontend\RootController;
use App\Http\Controllers\Frontend\BrandAssetController;
use App\Http\Controllers\Installer\InstallerController;
use App\Http\Controllers\Platform\PlatformAuthController;
use App\Http\Controllers\Platform\RestaurantPortalController;
use App\Http\Controllers\Platform\PlatformTenantController;
use App\Http\Controllers\Platform\PlatformInvitationController;
use App\Http\Controllers\Platform\PlatformAccountRecoveryController;
use App\Http\Controllers\Platform\PlatformControlPlaneController;
use App\Http\Controllers\Platform\PlatformLicenseController;
use App\Http\Controllers\Platform\PlatformSubscriptionController;
use App\Http\Controllers\Platform\PlatformTenantDomainController;
use App\Http\Controllers\Platform\PlatformMobileBuildController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [RestaurantPortalController::class, 'login'])->name('restaurant.login');
Route::post('/login/restaurant', [RestaurantPortalController::class, 'select'])->middleware('throttle:10,1')->name('restaurant.login.select');
Route::post('/login/restaurant/authenticate', [RestaurantPortalController::class, 'authenticate'])->name('restaurant.login.authenticate');
Route::post('/login/change-restaurant', [RestaurantPortalController::class, 'changeRestaurant'])->name('restaurant.login.change');
Route::get('/login/admin', [PlatformAuthController::class, 'showLogin'])->middleware('platform.host')->name('platform.login.admin');
Route::post('/login/admin', [PlatformAuthController::class, 'login'])->middleware(['platform.host', 'throttle:5,1'])->name('platform.login.admin.store');

Route::get('/brand-assets/platform-logo', [BrandAssetController::class, 'platformLogo'])->name('brand-assets.platform-logo');
Route::get('/brand-assets/app-logo', [BrandAssetController::class, 'appLogo'])->name('brand-assets.app-logo');

Route::prefix('install')->name('installer.')->middleware(['web'])->group(function () {
    Route::get('/', [InstallerController::class, 'index'])->name('index');
    Route::get('/requirement', [InstallerController::class, 'requirement'])->name('requirement');
    Route::get('/permission', [InstallerController::class, 'permission'])->name('permission');
    Route::get('/license', [InstallerController::class, 'license'])->name('license');
    Route::post('/license', [InstallerController::class, 'licenseStore'])->name('licenseStore');
    Route::get('/site', [InstallerController::class, 'site'])->name('site');
    Route::post('/site', [InstallerController::class, 'siteStore'])->name('siteStore');
    Route::get('/database', [InstallerController::class, 'database'])->name('database');
    Route::post('/database', [InstallerController::class, 'databaseStore'])->name('databaseStore');
    Route::get('/final', [InstallerController::class, 'final'])->name('final');
    Route::get('/final-store', [InstallerController::class, 'finalStore'])->name('finalStore');
});

Route::prefix('platform')->name('platform.')->middleware('platform.host')->group(function () {
    Route::get('/login', fn () => redirect()->route('platform.login.admin'))->name('login');
    Route::post('/login', [PlatformAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::post('/logout', [PlatformAuthController::class, 'logout'])->middleware('platform.admin')->name('logout');
    Route::get('/invite/{token}', [PlatformInvitationController::class, 'show'])->name('invitations.accept');
    Route::post('/invite/{token}', [PlatformInvitationController::class, 'accept'])->name('invitations.accept.store');
    Route::get('/invitation-accepted', [PlatformInvitationController::class, 'accepted'])->name('invitation.accepted');
    Route::get('/recover/{token}', [PlatformAccountRecoveryController::class, 'show'])->name('invitations.recover');
    Route::post('/recover/{token}', [PlatformAccountRecoveryController::class, 'complete'])->name('invitations.recover.store');

    Route::middleware('platform.admin')->group(function () {
        Route::get('/mobile-builds', [PlatformMobileBuildController::class, 'index'])->name('builds.index');
        Route::post('/mobile-builds', [PlatformMobileBuildController::class, 'store'])->name('builds.store');
        Route::put('/mobile-app-version-policy', [PlatformMobileBuildController::class, 'updateVersionPolicy'])->name('builds.version-policy.update');
        Route::get('/mobile-builds/{publicId}/download', [PlatformMobileBuildController::class, 'download'])->name('builds.download');
        Route::post('/mobile-builds/{publicId}/publication', [PlatformMobileBuildController::class, 'publish'])->name('builds.publish');
        Route::post('/mobile-firebase-configurations', [PlatformMobileBuildController::class, 'storeFirebaseConfiguration'])->name('builds.firebase.store');
        Route::delete('/mobile-firebase-configurations/{registrationId}', [PlatformMobileBuildController::class, 'removeFirebaseConfiguration'])->name('builds.firebase.remove');
        Route::post('/mobile-signing-credentials', [PlatformMobileBuildController::class, 'storeSigningCredential'])->name('builds.signing.store');
        Route::delete('/mobile-signing-credentials/{credentialId}', [PlatformMobileBuildController::class, 'revokeSigningCredential'])->name('builds.signing.revoke');
        Route::get('/', [PlatformControlPlaneController::class, 'overview'])->name('overview');
        Route::get('/settings', [PlatformControlPlaneController::class, 'settings'])->name('settings.index');
        Route::put('/settings', [PlatformControlPlaneController::class, 'updateSettings'])->name('settings.update');
        Route::put('/settings/mobile-storage', [PlatformControlPlaneController::class, 'updateMobileStorage'])->name('settings.mobile-storage.update');
        Route::get('/license', [PlatformLicenseController::class, 'show'])->name('license.index');
        Route::put('/license', [PlatformLicenseController::class, 'update'])->name('license.update');
        Route::get('/audit', [PlatformControlPlaneController::class, 'auditLogs'])->name('audit.index');
        Route::get('/billing/packages', [PlatformSubscriptionController::class, 'packages'])->name('billing.packages');
        Route::post('/billing/packages', [PlatformSubscriptionController::class, 'storePackage'])->name('billing.packages.store');
        Route::put('/billing/packages/{packageId}', [PlatformSubscriptionController::class, 'updatePackage'])->name('billing.packages.update');
        Route::get('/billing/payments', [PlatformSubscriptionController::class, 'payments'])->name('billing.payments');
        Route::get('/billing/payments/{paymentId}/proof', [PlatformSubscriptionController::class, 'proof'])->name('billing.payments.proof');
        Route::post('/billing/payments/{paymentId}/approve', [PlatformSubscriptionController::class, 'approve'])->name('billing.payments.approve');
        Route::post('/billing/payments/{paymentId}/reject', [PlatformSubscriptionController::class, 'reject'])->name('billing.payments.reject');
        Route::get('/restaurants', [PlatformTenantController::class, 'index'])->name('tenants.index');
        Route::get('/restaurants/{tenantId}', [PlatformTenantController::class, 'show'])->name('tenants.show');
        Route::post('/restaurants', [PlatformTenantController::class, 'store'])->name('tenants.store');
        Route::put('/restaurants/{tenantId}', [PlatformTenantController::class, 'update'])->name('tenants.update');
        Route::post('/restaurants/{tenantId}/assign-plan', [PlatformTenantController::class, 'assignPlan'])->name('tenants.assign-plan');
        Route::post('/restaurants/{tenantId}/activate', [PlatformTenantController::class, 'activate'])->name('tenants.activate');
        Route::post('/restaurants/{tenantId}/suspend', [PlatformTenantController::class, 'suspend'])->name('tenants.suspend');
        Route::delete('/restaurants/{tenantId}', [PlatformTenantController::class, 'archive'])->name('tenants.archive');
        Route::get('/restaurants/{tenantId}/domains', [PlatformTenantDomainController::class, 'index'])->name('tenants.domains');
        Route::post('/restaurants/{tenantId}/domains/custom', [PlatformTenantDomainController::class, 'storeCustom'])->name('tenants.domains.custom.store');
        Route::post('/restaurants/{tenantId}/domains/subdomain', [PlatformTenantDomainController::class, 'storeSubdomain'])->name('tenants.domains.subdomain.store');
        Route::post('/restaurants/{tenantId}/domains/{domainId}/verify', [PlatformTenantDomainController::class, 'verify'])->name('tenants.domains.verify');
        Route::post('/restaurants/{tenantId}/domains/{domainId}/primary', [PlatformTenantDomainController::class, 'makePrimary'])->name('tenants.domains.primary');
        Route::post('/restaurants/{tenantId}/domains/{domainId}/disable', [PlatformTenantDomainController::class, 'disable'])->name('tenants.domains.disable');
        Route::post('/restaurants/{tenantId}/domains/reassign/{domainId}', [PlatformTenantDomainController::class, 'reassign'])->name('tenants.domains.reassign');
        Route::get('/restaurants/{tenantId}/administrators', [PlatformTenantController::class, 'administrators'])->name('tenants.administrators');
        Route::post('/restaurants/{tenantId}/administrators/{user}/login-as', [PlatformTenantController::class, 'loginAsAdministrator'])->name('tenants.administrators.login-as');
        Route::post('/support/exit', [PlatformTenantController::class, 'exitSupportSession'])->name('support.exit');
        Route::post('/restaurants/{tenantId}/administrators/provision', [PlatformTenantController::class, 'provisionAdministrator'])->name('tenants.administrators.provision');
        Route::post('/restaurants/{tenantId}/administrators', [PlatformTenantController::class, 'inviteAdministrator'])->name('tenants.administrators.invite');
        Route::patch('/restaurants/{tenantId}/administrators/{user}', [PlatformTenantController::class, 'setAdministratorStatus'])->name('tenants.administrators.status');
        Route::put('/restaurants/{tenantId}/administrators/{user}/credentials', [PlatformTenantController::class, 'setAdministratorCredentials'])->name('tenants.administrators.credentials');
        Route::post('/restaurants/{tenantId}/invitations/{invitationId}/resend', [PlatformTenantController::class, 'resendInvitation'])->name('tenants.invitations.resend');
        Route::delete('/restaurants/{tenantId}/invitations/{invitationId}', [PlatformTenantController::class, 'cancelInvitation'])->name('tenants.invitations.cancel');
        Route::post('/restaurants/{tenantId}/administrators/{userId}/recover', [PlatformAccountRecoveryController::class, 'send'])->name('tenants.administrators.recover');
    });
});

Route::get('/integrations/google/callback', [\App\Http\Controllers\Admin\GoogleIntegrationController::class, 'callback'])
    ->middleware('throttle:10,1')
    ->name('integrations.google.callback');

Route::get('/', function () {
    $normalizeHost = static fn (string $value): string => strtolower(preg_replace('/^www\\./', '', rtrim($value, '.')));
    $allowedHosts = config('tenancy.platform_hosts', []);
    $platformHost = parse_url((string) config('app.url'), PHP_URL_HOST);
    if (is_string($platformHost) && $platformHost !== '') {
        $allowedHosts[] = $platformHost;
    }
    if (app()->environment('local', 'testing')) {
        $allowedHosts = array_merge($allowedHosts, ['localhost', '127.0.0.1', '::1']);
    }
    $allowedHosts = array_map(static fn ($value) => $normalizeHost((string) $value), $allowedHosts);
    if (in_array($normalizeHost(request()->getHost()), $allowedHosts, true)) {
        return view('platform.landing');
    }

    // Tenant storefronts continue to enter the existing Vue storefront.
    return redirect('/home');
})->name('home');
Route::prefix('payment')->name('payment.')->middleware(['installed', 'tenant.resolve'])->group(function () {
    Route::get('/{order}/pay', [PaymentController::class, 'index'])->name('index');
    Route::post('/{order}/pay', [PaymentController::class, 'payment'])->name('store');
    Route::match(['get', 'post'], '/{paymentGateway:slug}/{order}/success', [PaymentController::class, 'success'])->name('success');
    Route::match(['get', 'post'], '/{paymentGateway:slug}/{order}/fail', [PaymentController::class, 'fail'])->name('fail');
    Route::match(['get', 'post'], '/{paymentGateway:slug}/{order}/cancel', [PaymentController::class, 'cancel'])->name('cancel');
    Route::get('/successful/{order}', [PaymentController::class, 'successful'])->name('successful');
});
// Explicit tenant administration entry point on the shared Cloud Bistro host.
Route::get('/dashboard', [RootController::class, 'index'])->middleware(['installed', 'tenant.resolve'])->name('tenant.dashboard');

Route::get('/{any}', [RootController::class, 'index'])->middleware(['installed', 'tenant.resolve'])->where(['any' => '.*']);
