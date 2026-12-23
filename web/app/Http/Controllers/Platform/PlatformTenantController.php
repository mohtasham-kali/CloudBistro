<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\FeaturePackage;
use App\Models\TenantSubscription;
use App\Models\TenantInvitation;
use App\Models\PlatformSetting;
use App\Support\Tenancy\TenantContext;
use App\Services\TenantSettings;
use App\Support\Platform\PlatformAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class PlatformTenantController extends Controller
{
    public function show(int $tenantId)
    {
        $tenant = Tenant::withTrashed()->with(['domains', 'appInstallations'])->findOrFail($tenantId);
        $subscriptions = TenantSubscription::with(['package', 'payments.reviewer'])
            ->where('tenant_id', $tenant->id)->latest('starts_at')->get();
        $payments = \App\Models\SubscriptionPayment::with(['subscription', 'reviewer'])
            ->where('tenant_id', $tenant->id)->latest()->get();
        $pendingByCurrency = $payments->where('status', 'pending')->groupBy('currency')
            ->map(fn ($rows) => (float) $rows->sum('amount'));
        $builds = \App\Models\TenantMobileBuild::where('tenant_id', $tenant->id)->latest()->get();
        $identities = \App\Models\TenantMobileAppIdentity::with('firebaseRegistration')
            ->where('tenant_id', $tenant->id)->orderBy('app_type')->orderBy('platform')->get();
        $firebaseRegistrations = \App\Models\TenantAppRegistration::where('tenant_id', $tenant->id)->get();
        $signingCredentials = \App\Models\TenantMobileSigningCredential::where('tenant_id', $tenant->id)
            ->orderBy('app_type')->orderBy('platform')->get(['id','tenant_id','app_type','platform','credential_type','fingerprint','status','expires_at','updated_at']);
        $auditLogs = \App\Models\PlatformAuditLog::with('administrator:id,name,email')
            ->where('tenant_id', $tenant->id)->latest()->limit(100)->get();
        $availablePackages = FeaturePackage::where('is_active', true)->orderBy('sort_order')->orderBy('name')
            ->get(['id','name','price','currency','billing_period']);

        return view('platform.tenants.show', compact(
            'tenant', 'subscriptions', 'payments', 'pendingByCurrency', 'builds',
            'identities', 'firebaseRegistrations', 'signingCredentials', 'auditLogs', 'availablePackages'
        ));
    }

    public function index(Request $request)
    {
        $query = Tenant::withTrashed()->withCount(['domains', 'appInstallations'])
            ->when($request->filled('search'), function ($builder) use ($request): void {
                $term = trim($request->string('search')->toString());
                $builder->where(function ($where) use ($term): void {
                    $where->where('name', 'like', '%'.$term.'%')
                        ->orWhere('slug', 'like', '%'.$term.'%');
                    if (ctype_digit($term)) { $where->orWhere('id', (int) $term); }
                });
            })
            ->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->string('status')->toString()))
            ->when($request->filled('package_id'), function ($builder) use ($request): void {
                $packageId = $request->integer('package_id');
                $builder->whereHas('subscriptions', fn ($subscription) => $subscription->where('feature_package_id', $packageId)->whereIn('status', ['active', 'grace_period']));
            })
            ->when($request->boolean('archived'), fn ($builder) => $builder->onlyTrashed(), fn ($builder) => $builder->whereNull('deleted_at'))
            ->orderByDesc('id');
        $tenants = $query->paginate(25)->withQueryString();
        $currentSubscriptions = TenantSubscription::with('package')
            ->whereIn('tenant_id', $tenants->getCollection()->pluck('id'))
            ->whereIn('status', ['active', 'grace_period'])
            ->latest('starts_at')->get()->groupBy('tenant_id');
        $tenants->getCollection()->each(function ($tenant) use ($currentSubscriptions): void {
            $tenant->setRelation('currentSubscription', $currentSubscriptions->get($tenant->id)?->first());
        });
        $availablePackages = FeaturePackage::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'price', 'currency', 'billing_period']);
        $pendingPayments = DB::table('subscription_payments')
            ->whereIn('tenant_id', $tenants->getCollection()->pluck('id'))
            ->where('status', 'pending')
            ->select('tenant_id', 'currency')
            ->selectRaw('SUM(amount) as amount, COUNT(*) as payment_count')
            ->groupBy('tenant_id', 'currency')
            ->get()->groupBy('tenant_id');

        return view('platform.tenants.index', compact('tenants', 'availablePackages', 'pendingPayments'));
    }

    public function store(Request $request, PlatformAudit $audit)
    {
        $provisioningSetting = PlatformSetting::where('key', 'allow_new_tenants')->first();
        abort_if($provisioningSetting && $provisioningSetting->value === false, 403, 'New restaurant provisioning is disabled by platform settings.');

        $request->merge(['slug' => Str::lower((string) $request->input('slug'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', 'unique:tenants,slug'],
            'timezone' => ['nullable', 'timezone'],
            'locale' => ['nullable', 'string', 'max:16'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:190'],
            'owner_password' => ['required', 'string', 'min:12', 'confirmed'],
            'owner_pin' => ['required', 'digits:6'],
        ]);

        $ownerPinLookup = hash_hmac('sha256', $data['owner_pin'], (string) config('app.key'));
        abort_if(\App\Models\User::withoutGlobalScopes()->where('login_pin_lookup', $ownerPinLookup)->exists(), 422, 'This PIN is already assigned. Choose another PIN.');

        $tenant = DB::transaction(function () use ($data, $ownerPinLookup) {
            $tenant = Tenant::create([
                'name' => $data['name'],
                'slug' => Str::lower($data['slug']),
                'status' => Tenant::STATUS_PROVISIONING,
                'timezone' => $data['timezone'] ?? PlatformSetting::where('key', 'default_timezone')->first()?->value,
                'locale' => $data['locale'] ?? null,
                'app_release_channel' => PlatformSetting::where('key', 'default_app_release_channel')->first()?->value ?? 'stable',
            ]);

            $tenantContext = app(TenantContext::class);
            $previousTenant = $tenantContext->current();
            $tenantContext->set($tenant);
            $registrar = app(PermissionRegistrar::class);
            $registrar->setPermissionsTeamId($tenant->id);
            try {
                $owner = \App\Models\User::withoutGlobalScopes()->create([
                    'tenant_id' => $tenant->id,
                    'name' => $data['owner_name'],
                    'username' => Str::slug($data['owner_name']).'-'.Str::lower(Str::random(6)),
                    'email' => Str::lower(trim($data['owner_email'])),
                    'password' => Hash::make($data['owner_password']),
                    'branch_id' => 0,
                    'is_guest' => 0,
                    'status' => 5,
                    'email_verified_at' => now(),
                ]);
                $teamKey = config('permission.column_names.team_foreign_key', 'tenant_id');
                $role = Role::query()->firstOrNew([$teamKey => $tenant->id, 'name' => 'Owner', 'guard_name' => 'web']);
                $role->forceFill([$teamKey => $tenant->id, 'name' => 'Owner', 'guard_name' => 'web'])->save();
                $role->syncPermissions(Permission::where('guard_name', 'web')->get());
                $owner->assignRole($role);
                $pin = $data['owner_pin'];
                $owner->forceFill([
                    'login_pin_hash' => Hash::make($pin),
                    'login_pin_lookup' => $ownerPinLookup,
                    'login_pin_failed_attempts' => 0,
                    'login_pin_locked_until' => null,
                ])->save();

                app(TenantSettings::class)->group('theme')->set([
                    'theme_logo' => '',
                    'theme_favicon_logo' => '',
                    'theme_footer_logo' => '',
                    'theme_app_logo' => '',
                    'theme_app_name' => $tenant->name,
                    'theme_tagline' => null,
                    'theme_primary_color' => '#FF006B',
                    'theme_secondary_color' => '#1F2937',
                ]);
            } finally {
                $registrar->setPermissionsTeamId(null);
                $tenantContext->clear();
                if ($previousTenant !== null) {
                    $tenantContext->set($previousTenant);
                }
            }

            return $tenant;
        });

        $audit->record('tenant.created', $tenant, ['slug' => $tenant->slug]);
        $audit->record('tenant.owner.provisioned', $tenant, ['owner_email' => Str::lower($data['owner_email']), 'credentials_set' => true]);

        return redirect()->route('platform.tenants.index')
            ->with('status', 'Restaurant and owner account created. Email, password and PIN are ready for sign-in.');
    }

    public function update(Request $request, int $tenantId, PlatformAudit $audit)
    {
        $tenant = Tenant::withTrashed()->findOrFail($tenantId);
        $request->merge(['slug' => Str::lower((string) $request->input('slug'))]);
        $beforePlan = $tenant->only(['assigned_plan_name', 'subscription_status', 'subscription_ends_at']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('tenants', 'slug')->ignore($tenant->id)],
            'timezone' => ['nullable', 'timezone'],
            'locale' => ['nullable', 'string', 'max:16'],
            'assigned_plan_name' => ['nullable', 'string', 'max:120'],
            'subscription_status' => ['nullable', Rule::in(['not_configured', 'trialing', 'active', 'past_due', 'expired', 'suspended'])],
            'subscription_ends_at' => ['nullable', 'date'],
            'app_release_channel' => ['required', Rule::in(['stable', 'beta'])],
            'minimum_app_version' => ['nullable', 'string', 'max:32'],
        ]);

        $tenant->update([
            'name' => $data['name'],
            'slug' => Str::lower($data['slug']),
            'timezone' => $data['timezone'] ?? null,
            'locale' => $data['locale'] ?? null,
            'assigned_plan_name' => $data['assigned_plan_name'] ?? null,
            'subscription_status' => $data['subscription_status'] ?? 'not_configured',
            'subscription_ends_at' => $data['subscription_ends_at'] ?? null,
            'app_release_channel' => $data['app_release_channel'],
            'minimum_app_version' => $data['minimum_app_version'] ?? null,
        ]);

        $audit->record('tenant.updated', $tenant, ['changed_fields' => array_keys($data)]);
        $afterPlan = $tenant->only(['assigned_plan_name', 'subscription_status', 'subscription_ends_at']);
        if ($beforePlan != $afterPlan) {
            $audit->record('tenant.plan.metadata.updated', $tenant, ['before' => $beforePlan, 'after' => $afterPlan]);
        }
        return back()->with('status', 'Restaurant details updated.');
    }

    public function assignPlan(Request $request, int $tenantId, PlatformAudit $audit)
    {
        $featureKeys = ['branches', 'pos', 'online_orders', 'delivery', 'kiosk', 'analytics', 'ai_tools', 'custom_domain'];
        $data = $request->validate([
            'package_id' => ['required', 'integer', Rule::exists('feature_packages', 'id')->where('is_active', true)],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
            'custom_name' => ['nullable', 'string', 'max:120'],
            'custom_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'custom_currency' => ['nullable', 'regex:/^[A-Z]{3}$/'],
            'custom_billing_period' => ['nullable', Rule::in(['monthly', 'yearly'])],
            'custom_grace_days' => ['nullable', 'integer', 'min:0', 'max:90'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:730'],
            'features' => ['nullable', 'array'],
            'features.*.enabled' => ['required', 'boolean'],
            'features.*.limits' => ['nullable', 'array'],
        ]);
        $adminId = $request->user('platform_admin')->id;

        $subscription = DB::transaction(function () use ($tenantId, $data, $adminId, $featureKeys) {
            $tenant = Tenant::withTrashed()->whereKey($tenantId)->lockForUpdate()->firstOrFail();
            abort_unless($tenant->isActive(), 422, 'Activate the restaurant before assigning a plan.');
            abort_if($tenant->subscriptions()->where('status', 'pending')->exists(), 409, 'Review or reject the pending payment request before manually assigning a plan.');

            $package = FeaturePackage::with('features')
                ->whereKey($data['package_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->firstOrFail();
            $now = now();
            $previous = $tenant->subscriptions()
                ->whereIn('status', ['active', 'grace_period'])
                ->where(function ($query) use ($now) {
                    $query->whereNull('ends_at')
                        ->orWhere('ends_at', '>', $now)
                        ->orWhere('grace_ends_at', '>', $now);
                })
                ->latest('ends_at')
                ->first();
            $previous?->update(['status' => 'replaced']);

            $isCustom = collect(['custom_name', 'custom_price', 'custom_currency', 'custom_billing_period', 'custom_grace_days', 'duration_days'])
                ->contains(fn ($key) => array_key_exists($key, $data) && $data[$key] !== null)
                || array_key_exists('features', $data);
            $name = $data['custom_name'] ?? $package->name;
            $price = $data['custom_price'] ?? $package->price;
            $currency = $data['custom_currency'] ?? $package->currency;
            $period = $data['custom_billing_period'] ?? $package->billing_period;
            $graceDays = (int) ($data['custom_grace_days'] ?? $package->grace_period_days);
            $end = !empty($data['duration_days'])
                ? $now->copy()->addDays((int) $data['duration_days'])
                : ($period === 'yearly' ? $now->copy()->addYear() : $now->copy()->addMonth());

            $packageFeatures = $package->features->keyBy('feature_key');
            $submittedFeatures = $data['features'] ?? null;
            $snapshot = [];
            foreach ($featureKeys as $key) {
                $feature = $packageFeatures->get($key);
                $snapshot[$key] = [
                    'enabled' => $submittedFeatures !== null
                        ? (bool) ($submittedFeatures[$key]['enabled'] ?? false)
                        : (bool) ($feature?->is_enabled ?? false),
                    'limits' => $submittedFeatures !== null
                        ? ($submittedFeatures[$key]['limits'] ?? null)
                        : ($feature?->limits),
                ];
            }

            $subscription = TenantSubscription::create([
                'tenant_id' => $tenant->id,
                'feature_package_id' => $package->id,
                'feature_snapshot' => $snapshot,
                'package_name_snapshot' => $name,
                'price_snapshot' => $price,
                'currency_snapshot' => $currency,
                'is_custom_assignment' => $isCustom,
                'billing_period_snapshot' => $period,
                'grace_period_days_snapshot' => $graceDays,
                'status' => 'active',
                'starts_at' => $now,
                'ends_at' => $end,
                'grace_ends_at' => $graceDays > 0 ? $end->copy()->addDays($graceDays) : null,
                'approved_by' => $adminId,
                'previous_subscription_id' => $previous?->id,
            ]);

            $tenant->update([
                'assigned_plan_name' => $name,
                'subscription_status' => 'active',
                'subscription_ends_at' => $end,
            ]);

            return $subscription;
        });

        $audit->record('billing.plan.manually_assigned', $subscription, [
            'package_id' => $data['package_id'],
            'custom_assignment' => (bool) $subscription->is_custom_assignment,
            'package_name' => $subscription->package_name_snapshot,
            'price' => $subscription->price_snapshot,
            'currency' => $subscription->currency_snapshot,
            'features' => $subscription->feature_snapshot,
            'reason' => $data['reason'],
            'payment_collected' => false,
        ], $tenantId);

        return back()->with('status', 'Restaurant package assigned with its own feature and pricing snapshot. No payment was recorded.');
    }

    public function activate(int $tenantId, PlatformAudit $audit)
    {
        $tenant = Tenant::withTrashed()->findOrFail($tenantId);
        if ($tenant->trashed()) {
            $tenant->restore();
        }
        $tenant->forceFill(['status' => Tenant::STATUS_ACTIVE])->save();
        $audit->record('tenant.activated', $tenant, ['status' => Tenant::STATUS_ACTIVE]);

        return back()->with('status', 'Restaurant activated.');
    }

    public function suspend(int $tenantId, PlatformAudit $audit)
    {
        $tenant = Tenant::withTrashed()->findOrFail($tenantId);
        $tenant->forceFill(['status' => Tenant::STATUS_SUSPENDED])->save();
        $audit->record('tenant.suspended', $tenant, ['status' => Tenant::STATUS_SUSPENDED]);

        return back()->with('status', 'Restaurant suspended. Tenant access is blocked by tenant resolution.');
    }

    public function archive(int $tenantId, PlatformAudit $audit)
    {
        $tenant = Tenant::withTrashed()->findOrFail($tenantId);
        $tenant->forceFill(['status' => Tenant::STATUS_ARCHIVED])->save();
        $tenant->delete();
        $audit->record('tenant.archived', $tenant, ['status' => Tenant::STATUS_ARCHIVED]);

        return back()->with('status', 'Restaurant archived. Its data has been retained.');
    }

    public function administrators(int $tenantId)
    {
        $tenant = Tenant::withTrashed()->findOrFail($tenantId);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
        $users = \App\Models\User::withoutGlobalScopes()->where('tenant_id', $tenant->id)
            ->with('roles')->orderBy('name')->get(['id', 'name', 'email', 'status', 'created_at']);

        $invitations = TenantInvitation::where('tenant_id', $tenant->id)
            ->latest()->get(['id', 'name', 'email', 'role', 'expires_at', 'accepted_at']);

        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        return view('platform.tenants.administrators', compact('tenant', 'users', 'invitations'));
    }

    public function provisionAdministrator(Request $request, int $tenantId, PlatformAudit $audit)
    {
        $tenant = Tenant::withTrashed()->findOrFail($tenantId);
        abort_unless($tenant->isActive(), 422, 'Activate the restaurant before creating administrator accounts.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'role' => ['required', Rule::in(['owner', 'admin'])],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'pin' => ['required', 'digits:6'],
        ]);
        $email = Str::lower(trim($data['email']));
        $pinLookup = hash_hmac('sha256', $data['pin'], (string) config('app.key'));
        $context = app(TenantContext::class);
        $registrar = app(PermissionRegistrar::class);
        $context->set($tenant);
        $registrar->setPermissionsTeamId($tenant->id);
        try {
            abort_if(\App\Models\User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('email', $email)->exists(), 422, 'This email already has an account in this restaurant.');
            abort_if(\App\Models\User::withoutGlobalScopes()->where('login_pin_lookup', $pinLookup)->exists(), 422, 'This PIN is already assigned. Choose another PIN.');
            DB::transaction(function () use ($tenant, $data, $email, $pinLookup) {
                $user = \App\Models\User::withoutGlobalScopes()->create([
                    'tenant_id' => $tenant->id,
                    'name' => $data['name'],
                    'username' => Str::slug($data['name']).'-'.Str::lower(Str::random(6)),
                    'email' => $email,
                    'password' => Hash::make($data['password']),
                    'branch_id' => 0,
                    'is_guest' => 0,
                    'status' => 5,
                    'email_verified_at' => now(),
                ]);
                $teamKey = config('permission.column_names.team_foreign_key', 'tenant_id');
                $roleName = $data['role'] === 'owner' ? 'Owner' : 'Admin';
                $role = Role::query()->firstOrNew([$teamKey => $tenant->id, 'name' => $roleName, 'guard_name' => 'web']);
                $role->forceFill([$teamKey => $tenant->id, 'name' => $roleName, 'guard_name' => 'web'])->save();
                $role->syncPermissions(Permission::where('guard_name', 'web')->get());
                $user->assignRole($role);
                $user->forceFill([
                    'login_pin_hash' => Hash::make($data['pin']),
                    'login_pin_lookup' => $pinLookup,
                    'login_pin_failed_attempts' => 0,
                    'login_pin_locked_until' => null,
                ])->save();
            });
        } finally {
            $registrar->setPermissionsTeamId(null);
            $context->clear();
        }
        $audit->record('tenant.admin.provisioned', $tenant, ['email' => $email, 'role' => $data['role']]);
        return back()->with('status', 'Administrator account created. Email, password and PIN are ready; no invitation was sent.');
    }

    public function inviteAdministrator(Request $request, int $tenantId, PlatformAudit $audit)
    {
        $tenant = Tenant::withTrashed()->findOrFail($tenantId);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'role' => ['required', Rule::in(['owner', 'admin'])],
        ]);

        if ($tenant->trashed() || $tenant->status !== Tenant::STATUS_ACTIVE) {
            return back()->withErrors(['tenant' => 'Activate the restaurant before inviting administrators.']);
        }

        $this->sendInvitation($request, $tenant, $data['name'], $data['email'], $data['role']);
        $audit->record('tenant.admin.invited', $tenant, ['email' => Str::lower($data['email']), 'role' => $data['role']]);

        return back()->with('status', 'Invitation sent.');
    }

    public function setAdministratorStatus(Request $request, int $tenantId, int $user, PlatformAudit $audit)
    {
        $tenant = Tenant::withTrashed()->findOrFail($tenantId);
        $data = $request->validate(['status' => ['required', 'integer', Rule::in([5, 10])]]);
        $account = \App\Models\User::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)->findOrFail($user);
        $context = app(TenantContext::class);
        $registrar = app(PermissionRegistrar::class);
        $context->set($tenant);
        $registrar->setPermissionsTeamId($tenant->id);
        try {
            if ((int) $data['status'] === 10 && $account->hasRole('Owner')) {
                $activeOwners = \App\Models\User::withoutGlobalScopes()
                    ->where('tenant_id', $tenant->id)
                    ->where('status', 5)
                    ->whereHas('roles', fn ($query) => $query->where('name', 'Owner'))
                    ->count();
                abort_if($activeOwners <= 1, 422, 'The last active restaurant owner cannot be disabled.');
            }
            $account->forceFill(['status' => $data['status']])->save();
        } finally {
            $registrar->setPermissionsTeamId(null);
            $context->clear();
        }

        $audit->record('tenant.user.status_changed', $account, ['status' => (int) $data['status']], $tenant->id);
        return back()->with('status', 'Restaurant administrator access updated.');
    }

    public function loginAsAdministrator(Request $request, int $tenantId, int $userId, PlatformAudit $audit)
    {
        $tenant = Tenant::query()->findOrFail($tenantId);
        abort_unless($tenant->isActive(), 422, 'Only active restaurants can be opened.');
        $account = \App\Models\User::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)->where('status', 5)->findOrFail($userId);

        $context = app(TenantContext::class);
        $registrar = app(PermissionRegistrar::class);
        $context->set($tenant);
        $registrar->setPermissionsTeamId($tenant->id);
        try {
            abort_unless($account->hasAnyRole(['Admin', 'Owner']), 403, 'Support login requires a restaurant Owner or Admin account.');
            $role = $account->roles->first();
            abort_unless($role, 403, 'The selected administrator has no assigned role.');

            $permissionService = app(\App\Services\PermissionService::class);
            $menuService = app(\App\Services\MenuService::class);
            $permission = \App\Http\Resources\PermissionResource::collection($permissionService->permission($role));
            $menus = \App\Http\Resources\MenuResource::collection(collect($menuService->menu($role)));
            $defaultPermission = \App\Libraries\AppLibrary::defaultPermission($permission);
            $defaultMenu = (object) \App\Libraries\AppLibrary::defaultMenu($menuService->menu($role), $defaultPermission);
            \Illuminate\Support\Facades\Auth::guard('web')->setUser($account);
            $branchId = $account->branch_id;
            if ((int) $branchId === 0) {
                $branchId = app(TenantSettings::class)->group('site')->get('site_default_branch');
            }
            // The preferred branch is a convenience setting, not a prerequisite
            // for a Super Admin support session. Older installations can have an
            // incomplete default_access schema or a missing tenant default branch;
            // never let that optional write block impersonation after authorization.
            if ($branchId !== null && (int) $branchId > 0) {
                try {
                    app(\App\Services\DefaultAccessService::class)->storeOrUpdate(['branch_id' => (int) $branchId]);
                } catch (\Throwable $exception) {
                    \Illuminate\Support\Facades\Log::warning('Super Admin support login could not persist the restaurant default branch preference.', [
                        'tenant_id' => $tenant->id,
                        'user_id' => $account->id,
                        'exception' => $exception,
                    ]);
                }
            }
            $supportToken = $account->createToken('super-admin-support', ['*'], now()->addMinutes(60));
            $token = $supportToken->plainTextToken;
            $supportTokenId = $supportToken->accessToken->id;
            $payload = [
                'message' => 'Super Admin support session started.',
                'token' => $token,
                'branch_id' => (int) $branchId,
                'user' => (new \App\Http\Resources\UserResource($account))->resolve(),
                'menu' => $menus->resolve(),
                'permission' => $permission->resolve(),
                'defaultPermission' => $defaultPermission,
                'defaultMenu' => $defaultMenu,
            ];
        } finally {
            $registrar->setPermissionsTeamId(null);
            $context->clear();
        }

        $request->session()->put('restaurant_portal_tenant', $tenant->public_id);
        $request->session()->put('support_login_payload', $payload);
        $request->session()->put('support_mode', true);
        $request->session()->put('support_token_id', $supportTokenId);
        $audit->record('tenant.admin.support_login_started', $account, [
            'platform_admin_id' => $request->user('platform_admin')->id,
            'expires_in_minutes' => 60,
        ], $tenant->id);

        return redirect()->route('restaurant.login');
    }

    public function exitSupportSession(Request $request, PlatformAudit $audit)
    {
        $tenantPublicId = $request->session()->get('restaurant_portal_tenant');
        $tenant = $tenantPublicId ? Tenant::where('public_id', $tenantPublicId)->first() : null;
        $tokenId = $request->session()->pull('support_token_id');
        if ($tokenId) {
            DB::table('personal_access_tokens')->where('id', $tokenId)->delete();
        }
        $request->session()->forget(['restaurant_portal_tenant', 'support_login_payload', 'support_mode']);
        $audit->record('tenant.admin.support_login_ended', $tenant, [
            'platform_admin_id' => $request->user('platform_admin')->id,
        ], $tenant?->id);

        return redirect()->route('platform.overview');
    }

    public function setAdministratorCredentials(Request $request, int $tenantId, int $user, PlatformAudit $audit)
    {
        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:190'],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
            'pin' => ['nullable', 'digits:6'],
        ]);
        abort_if(empty($data['email']) && empty($data['password']) && empty($data['pin']), 422, 'Provide a new email, password, or PIN.');

        $tenant = Tenant::withTrashed()->findOrFail($tenantId);
        $account = \App\Models\User::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($user);
        $context = app(TenantContext::class);
        $registrar = app(PermissionRegistrar::class);
        $context->set($tenant);
        $registrar->setPermissionsTeamId($tenant->id);

        try {
            $changes = [];
            if (!empty($data['email'])) {
                $email = Str::lower(trim($data['email']));
                $duplicateEmail = \App\Models\User::withoutGlobalScopes()
                    ->where('tenant_id', $tenant->id)
                    ->where('email', $email)
                    ->where('id', '!=', $account->id)
                    ->exists();
                abort_if($duplicateEmail, 422, 'This email is already used by another account in this restaurant.');
                $changes['email'] = $email;
            }

            if (!empty($data['password'])) {
                $changes['password'] = Hash::make($data['password']);
            }

            if (!empty($data['pin'])) {
                $lookup = hash_hmac('sha256', $data['pin'], (string) config('app.key'));
                $duplicatePin = \App\Models\User::withoutGlobalScopes()
                    ->where('login_pin_lookup', $lookup)
                    ->where('id', '!=', $account->id)
                    ->exists();
                abort_if($duplicatePin, 422, 'This PIN is already assigned to another account. Choose another PIN.');
                $changes['login_pin_hash'] = Hash::make($data['pin']);
                $changes['login_pin_lookup'] = $lookup;
                $changes['login_pin_failed_attempts'] = 0;
                $changes['login_pin_locked_until'] = null;
            }

            $account->forceFill($changes)->save();
            $account->tokens()->delete();
        } finally {
            $registrar->setPermissionsTeamId(null);
            $context->clear();
        }

        $audit->record('tenant.user.credentials_reset', $account, [
            'email_updated' => !empty($data['email']),
            'password_reset' => !empty($data['password']),
            'pin_reset' => !empty($data['pin']),
        ], $tenant->id);

        return back()->with('status', 'Administrator credentials updated. The old password was not required.');
    }

    public function resendInvitation(Request $request, int $tenantId, int $invitationId, PlatformAudit $audit)
    {
        $tenant = Tenant::withTrashed()->findOrFail($tenantId);
        $invitation = TenantInvitation::findOrFail($invitationId);
        abort_unless($invitation->tenant_id === $tenant->id, 404);
        abort_if($invitation->accepted_at !== null, 409, 'Invitation already accepted.');

        $invitation->delete();
        $this->sendInvitation($request, $tenant, $invitation->name, $invitation->email, $invitation->role);
        $audit->record('tenant.invitation.resent', $tenant, ['email' => $invitation->email, 'role' => $invitation->role]);

        return back()->with('status', 'A fresh invitation has been sent.');
    }

    public function cancelInvitation(int $tenantId, int $invitationId, PlatformAudit $audit)
    {
        $tenant = Tenant::withTrashed()->findOrFail($tenantId);
        $invitation = TenantInvitation::where('tenant_id', $tenant->id)->findOrFail($invitationId);
        abort_if($invitation->accepted_at !== null, 409, 'An accepted invitation cannot be cancelled.');
        $invitation->delete();
        $audit->record('tenant.invitation.cancelled', $tenant, ['email' => $invitation->email, 'role' => $invitation->role]);

        return back()->with('status', 'Invitation cancelled.');
    }

    private function sendInvitation(Request $request, Tenant $tenant, string $name, string $email, string $role): void
    {
        TenantInvitation::where('tenant_id', $tenant->id)
            ->where('email', Str::lower($email))
            ->whereNull('accepted_at')
            ->delete();

        $plainToken = Str::random(64);
        $invitation = TenantInvitation::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'email' => Str::lower($email),
            'role' => $role,
            'token_hash' => hash('sha256', $plainToken),
            'invited_by' => $request->user('platform_admin')?->id,
            'expires_at' => now()->addHours(48),
        ]);

        $url = route('platform.invitations.accept', ['token' => $plainToken]);
        Mail::raw("You have been invited to manage {$tenant->name} on Cloud Bistro. Accept your invitation within 48 hours: {$url}", function ($message) use ($email, $tenant) {
            $message->to($email)->subject("Cloud Bistro invitation — {$tenant->name}");
        });
    }
}
