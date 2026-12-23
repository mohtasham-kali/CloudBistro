<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformAuditLog;
use App\Models\PlatformSetting;
use App\Models\Tenant;
use App\Support\Platform\PlatformAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;

class PlatformControlPlaneController extends Controller
{
    private const SETTINGS = [
        'platform_name' => ['label' => 'Platform name', 'type' => 'string', 'max' => 120],
        'support_email' => ['label' => 'Support email', 'type' => 'email', 'max' => 190],
        'default_timezone' => ['label' => 'Default timezone', 'type' => 'timezone', 'max' => 64],
        'maintenance_mode' => ['label' => 'Platform maintenance mode', 'type' => 'boolean'],
        'allow_new_tenants' => ['label' => 'Allow new restaurant provisioning', 'type' => 'boolean'],
        'default_app_release_channel' => ['label' => 'Default app release channel', 'type' => 'in:stable,beta'],
        'billing_currency' => ['label' => 'Platform billing currency', 'type' => 'string', 'max' => 3],
        'manual_billing_enabled' => ['label' => 'Enable manual billing workflows', 'type' => 'boolean'],
        'payment_bank_name' => ['label' => 'Receiving bank', 'type' => 'string', 'max' => 120],
        'payment_account_title' => ['label' => 'Bank account title', 'type' => 'string', 'max' => 190],
        'payment_account_number' => ['label' => 'Bank account number', 'type' => 'string', 'max' => 80],
        'payment_iban' => ['label' => 'IBAN', 'type' => 'string', 'max' => 80],
        'payment_easypaisa_number' => ['label' => 'Easypaisa receiving number', 'type' => 'string', 'max' => 40],
        'payment_instructions' => ['label' => 'Payment instructions for restaurants', 'type' => 'string', 'max' => 2000],
    ];

    public function overview()
    {
        $tenants = Tenant::withTrashed()
            ->withCount(['domains', 'appInstallations'])
            ->with(['domains:id,tenant_id,domain,status,is_primary', 'appInstallations:id,tenant_id,app_type,platform,bundle_identifier,status,last_seen_at'])
            ->orderByDesc('id')->paginate(20);

        $counts = [
            'total' => Tenant::withTrashed()->count(),
            'active' => Tenant::where('status', Tenant::STATUS_ACTIVE)->count(),
            'suspended' => Tenant::withTrashed()->where('status', Tenant::STATUS_SUSPENDED)->count(),
            'pending_domains' => DB::table('tenant_domains')->where('status', 'pending')->count(),
            'active_apps' => DB::table('tenant_app_installations')->where('status', 'active')->count(),
        ];

        $monthStart = now()->startOfMonth();
        $billingCurrency = strtoupper((string) (PlatformSetting::where('key', 'billing_currency')->first()?->value ?: 'PKR'));
        $billingMetrics = [
            'currency' => $billingCurrency,
            'expected_monthly' => (float) DB::table('tenant_subscriptions as subscriptions')
                ->join('feature_packages as packages', 'packages.id', '=', 'subscriptions.feature_package_id')
                ->whereRaw('COALESCE(subscriptions.currency_snapshot, packages.currency) = ?', [$billingCurrency])
                ->whereIn('subscriptions.status', ['active', 'grace_period'])
                ->where(function ($query) {
                    $query->whereNull('subscriptions.starts_at')->orWhere('subscriptions.starts_at', '<=', now());
                })
                ->where(function ($query) {
                    $query->whereNull('subscriptions.ends_at')->orWhere('subscriptions.ends_at', '>=', now());
                })
                ->sum(DB::raw("CASE WHEN COALESCE(subscriptions.billing_period_snapshot, packages.billing_period) = 'yearly' THEN COALESCE(subscriptions.price_snapshot, packages.price) / 12 ELSE COALESCE(subscriptions.price_snapshot, packages.price) END")),
            'received_month' => (float) DB::table('subscription_payments')->where('status', 'approved')->where('currency', $billingCurrency)
                ->whereBetween('reviewed_at', [$monthStart, now()])->sum('amount'),
            'pending_amount' => (float) DB::table('subscription_payments')->where('status', 'pending')->where('currency', $billingCurrency)->sum('amount'),
            'pending_count' => (int) DB::table('subscription_payments')->where('status', 'pending')->where('currency', $billingCurrency)->count(),
            'overdue_count' => (int) DB::table('tenant_subscriptions')->whereIn('status', ['active', 'grace_period'])
                ->whereNotNull('ends_at')->where('ends_at', '<', now())
                ->where(function ($query) { $query->whereNull('grace_ends_at')->orWhere('grace_ends_at', '<', now()); })->count(),
        ];

        $recentAudit = PlatformAuditLog::with(['administrator:id,name,email', 'tenant:id,name'])
            ->latest()->limit(15)->get();

        return view('platform.overview', compact('tenants', 'counts', 'recentAudit', 'billingMetrics'));
    }

    public function settings()
    {
        $settings = PlatformSetting::all()->keyBy('key');
        $storage = [
            'driver' => $settings->get('mobile_storage_driver')?->value ?: 'local',
            'bucket' => $settings->get('mobile_s3_bucket')?->value,
            'region' => $settings->get('mobile_s3_region')?->value,
            'root' => $settings->get('mobile_s3_root')?->value ?: 'cloudbistro',
            'access_key_configured' => (bool) $settings->get('mobile_s3_key')?->value,
            'secret_configured' => (bool) $settings->get('mobile_s3_secret')?->value,
        ];
        return view('platform.settings', ['definitions' => self::SETTINGS, 'settings' => $settings, 'storage' => $storage]);
    }

    public function updateSettings(Request $request, PlatformAudit $audit)
    {
        $rules = [];
        foreach (self::SETTINGS as $key => $definition) {
            $rules[$key] = match ($definition['type']) {
                'boolean' => ['sometimes', 'boolean'],
                'email' => ['nullable', 'email', 'max:'.$definition['max']],
                'timezone' => ['nullable', 'timezone'],
                'in:stable,beta' => ['required', 'in:stable,beta'],
                default => ['nullable', 'string', 'max:'.$definition['max']],
            };
        }
        $data = $request->validate($rules);
        $adminId = $request->user('platform_admin')->id;
        DB::transaction(function () use ($data, $adminId, $audit): void {
            foreach (self::SETTINGS as $key => $definition) {
                $value = $data[$key] ?? ($definition['type'] === 'boolean' ? false : null);
                $setting = PlatformSetting::firstOrNew(['key' => $key]);
                $before = $setting->exists ? $setting->value : null;
                $setting->value = $value;
                $setting->updated_by = $adminId;
                $setting->save();

                if ($before !== $value) {
                    $audit->record(str_starts_with($key, 'billing_') || $key === 'manual_billing_enabled' ? 'platform.billing.settings.updated' : 'platform.setting.updated', $setting, [
                        'key' => $key,
                        'before' => $before,
                        'after' => $value,
                    ]);
                }
            }
        });

        return back()->with('status', 'Platform-wide settings saved.');
    }

    public function updateMobileStorage(Request $request, PlatformAudit $audit)
    {
        $data = $request->validate([
            'mobile_storage_driver' => ['required', 'in:local,s3'],
            'mobile_s3_bucket' => ['nullable', 'string', 'max:190'],
            'mobile_s3_region' => ['nullable', 'string', 'max:80'],
            'mobile_s3_root' => ['nullable', 'string', 'max:190', 'regex:/^[A-Za-z0-9_\\/-]*$/'],
            'mobile_s3_access_key' => ['nullable', 'string', 'max:255'],
            'mobile_s3_secret_key' => ['nullable', 'string', 'max:255'],
        ]);
        if ($data['mobile_storage_driver'] === 's3') {
            $hasKey = filled($data['mobile_s3_access_key'] ?? null) || filled(PlatformSetting::where('key', 'mobile_s3_key')->value('value'));
            $hasSecret = filled($data['mobile_s3_secret_key'] ?? null) || filled(PlatformSetting::where('key', 'mobile_s3_secret')->value('value'));
            abort_unless(filled($data['mobile_s3_bucket'] ?? null) && filled($data['mobile_s3_region'] ?? null) && $hasKey && $hasSecret, 422,
                'Enter the S3 bucket, region, access key and secret before enabling S3. Leave password fields blank to retain saved credentials.');
        }
        $adminId = $request->user('platform_admin')->id;
        DB::transaction(function () use ($data, $adminId, $audit): void {
            foreach ([
                'mobile_storage_driver' => $data['mobile_storage_driver'],
                'mobile_s3_bucket' => $data['mobile_s3_bucket'] ?? null,
                'mobile_s3_region' => $data['mobile_s3_region'] ?? null,
                'mobile_s3_root' => $data['mobile_s3_root'] ?? 'cloudbistro',
            ] as $key => $value) {
                $setting = PlatformSetting::firstOrNew(['key' => $key]);
                $setting->value = $value;
                $setting->updated_by = $adminId;
                $setting->save();
            }
            foreach (['mobile_s3_access_key' => 'mobile_s3_key', 'mobile_s3_secret_key' => 'mobile_s3_secret'] as $input => $key) {
                if (filled($data[$input] ?? null)) {
                    $setting = PlatformSetting::firstOrNew(['key' => $key]);
                    $setting->value = Crypt::encryptString($data[$input]);
                    $setting->updated_by = $adminId;
                    $setting->save();
                }
            }
            $audit->record('platform.mobile_storage.updated', null, [
                'driver' => $data['mobile_storage_driver'],
                'bucket' => $data['mobile_s3_bucket'] ?? null,
                'credentials_changed' => filled($data['mobile_s3_access_key'] ?? null) || filled($data['mobile_s3_secret_key'] ?? null),
            ]);
        });
        return back()->with('status', 'Mobile artifact storage configuration saved.');
    }

    public function auditLogs(Request $request)
    {
        $logs = PlatformAuditLog::with(['administrator:id,name,email', 'tenant:id,name'])
            ->when($request->filled('tenant_id'), fn ($query) => $query->where('tenant_id', $request->integer('tenant_id')))
            ->when($request->filled('action'), fn ($query) => $query->where('action', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $request->string('action')->toString()).'%'))
            ->latest()->paginate(50)->withQueryString();

        $tenants = Tenant::withTrashed()->orderBy('name')->get(['id', 'name']);
        return view('platform.audit', compact('logs', 'tenants'));
    }
}
