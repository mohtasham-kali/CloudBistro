<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\SocialLogin;
use App\Models\PaymentGateway;
use App\Models\SmsGateway;
use App\Models\TenantGatewayOption;
use App\Support\Tenancy\PolymorphicTenantResolver;
use App\Support\Tenancy\TenantContext;
use App\Services\TenantSettings;
use Dipokhalder\Settings\Facades\Settings;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BackfillTenantOne extends Command
{
    protected $signature = 'tenancy:backfill-tenant-one
        {--name= : Existing restaurant name for tenant #1}
        {--slug= : Stable tenant slug}
        {--confirm-legacy-single-tenant : Confirm every unassigned row in the listed tables belongs to the original restaurant}';

    protected $description = 'Create or reuse tenant #1 and idempotently assign legacy single-restaurant rows to it.';

    private const TABLES = [
        'users',
        'otps',
        'addresses',
        'orders',
        'order_items',
        'transactions',
        'order_addresses',
        'capture_payment_notifications',
        'branches',
        'items',
        'taxes',
        'item_categories',
        'item_attributes',
        'offers',
        'coupons',
        'order_coupons',
        'push_notifications',
        'notification_alerts',
        'messages',
        'message_histories',
        'roles',
        'model_has_roles',
        'model_has_permissions',
        'kiosk_machines',
        'dining_tables',
        'time_slots',
        'sliders',
        'pages',
        'subscribers',
        'item_variations',
        'item_extras',
        'item_addons',
        'offer_items',
        'menu_sections',
        'menu_templates',
        'ai_agents',
        'ai_chat_histories',
        'notifications',
        'default_access',
        'translations',
        'analytics',
        'analytic_sections',
    ];

    public function handle(): int
    {
        if (!$this->option('confirm-legacy-single-tenant')) {
            $this->error('Refusing to backfill without --confirm-legacy-single-tenant.');
            return self::FAILURE;
        }

        $name = trim((string) $this->option('name'));
        $slug = Str::slug((string) $this->option('slug'));

        if ($name === '' || $slug === '') {
            $this->error('Both --name and --slug are required.');
            return self::FAILURE;
        }

        try {
            $tenant = Tenant::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'status' => Tenant::STATUS_PROVISIONING]
            );

            if ($tenant->name !== $name) {
                throw new InvalidArgumentException('The existing tenant slug belongs to a different tenant name.');
            }

            $tenantContext = app(TenantContext::class);
            $tenantContext->set($tenant);
            try {
                $counts = DB::transaction(function () use ($tenant): array {
                $updated = [];

                foreach (self::TABLES as $table) {
                    if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'tenant_id')) {
                        continue;
                    }

                    $updated[$table] = DB::table($table)
                        ->whereNull('tenant_id')
                        ->update(['tenant_id' => $tenant->getKey()]);
                }

                // Media is polymorphic: assign ownership from its actual owner
                // rather than assuming every media row belongs to Tenant #1.
                $mediaUpdated = 0;
                if (Schema::hasTable('media') && Schema::hasColumn('media', 'tenant_id')) {
                    DB::table('media')->whereNull('tenant_id')->orderBy('id')->chunk(100, function ($mediaRows) use (&$mediaUpdated): void {
                        foreach ($mediaRows as $mediaRow) {
                            $modelClass = Relation::getMorphedModel((string) $mediaRow->model_type)
                                ?: (string) $mediaRow->model_type;

                            if (!class_exists($modelClass) || !is_subclass_of($modelClass, Model::class)) {
                                throw new InvalidArgumentException("Media {$mediaRow->id} has an unresolvable owner type.");
                            }

                            $owner = $modelClass::withoutGlobalScopes()->find($mediaRow->model_id);
                            $ownerTenantId = $owner
                                ? app(PolymorphicTenantResolver::class)->resolve($owner)
                                : null;

                            if ($ownerTenantId === null) {
                                throw new InvalidArgumentException("Media {$mediaRow->id} has no verifiable tenant-owned polymorphic owner.");
                            }

                            $mediaUpdated += DB::table('media')
                                ->where('id', $mediaRow->id)
                                ->whereNull('tenant_id')
                                ->update(['tenant_id' => $ownerTenantId]);
                        }
                    });
                }

                if (Schema::hasTable('media') && Schema::hasColumn('media', 'tenant_id')) {
                    DB::table('media')->whereNotNull('tenant_id')->orderBy('id')->chunk(100, function ($mediaRows): void {
                        foreach ($mediaRows as $mediaRow) {
                            $modelClass = Relation::getMorphedModel((string) $mediaRow->model_type)
                                ?: (string) $mediaRow->model_type;
                            if (!class_exists($modelClass) || !is_subclass_of($modelClass, Model::class)) {
                                throw new InvalidArgumentException("Media {$mediaRow->id} has an unresolvable owner type.");
                            }

                            $owner = $modelClass::withoutGlobalScopes()->find($mediaRow->model_id);
                            $ownerTenantId = $owner
                                ? app(PolymorphicTenantResolver::class)->resolve($owner)
                                : null;

                            if ($ownerTenantId === null || $ownerTenantId !== (int) $mediaRow->tenant_id) {
                                throw new InvalidArgumentException("Media {$mediaRow->id} tenant ownership does not match its polymorphic owner.");
                            }
                        }
                    });
                }
                $updated['media'] = $mediaUpdated;

                // Copy legacy payment and SMS credentials/status into encrypted tenant options.
                foreach ([
                    'payment' => PaymentGateway::class,
                    'sms' => SmsGateway::class,
                ] as $gatewayType => $modelClass) {
                    foreach ($modelClass::query()->with('gatewayOptions')->get() as $gateway) {
                        TenantGatewayOption::query()->firstOrCreate(
                            [
                                'tenant_id' => $tenant->getKey(),
                                'gateway_type' => $gatewayType,
                                'gateway_id' => $gateway->getKey(),
                                'option' => $gateway->slug . '_status',
                            ],
                            ['value' => (string) $gateway->status]
                        );

                        foreach ($gateway->gatewayOptions as $option) {
                            TenantGatewayOption::query()->firstOrCreate(
                                [
                                    'tenant_id' => $tenant->getKey(),
                                    'gateway_type' => $gatewayType,
                                    'gateway_id' => $gateway->getKey(),
                                    'option' => $option->option,
                                ],
                                ['value' => $option->value === null ? null : (string) $option->value]
                            );
                        }
                    }
                }

                // Copy legacy shared OAuth credentials into Tenant #1 exactly once.
                // Existing tenant-specific values are never overwritten on reruns.
                foreach (SocialLogin::query()->with('gatewayOptions')->get() as $provider) {
                    TenantGatewayOption::query()->firstOrCreate(
                        [
                            'tenant_id' => $tenant->getKey(),
                            'gateway_type' => 'social_login',
                            'gateway_id' => $provider->getKey(),
                            'option' => 'status',
                        ],
                        ['value' => (string) $provider->status]
                    );

                    foreach ($provider->gatewayOptions as $option) {
                        TenantGatewayOption::query()->firstOrCreate(
                            [
                                'tenant_id' => $tenant->getKey(),
                                'gateway_type' => 'social_login',
                                'gateway_id' => $provider->getKey(),
                                'option' => $option->option,
                            ],
                            ['value' => $option->value === null ? null : (string) $option->value]
                        );
                    }
                }

                return $updated;
            });

            // Copy the legacy shared settings groups to Tenant #1 only when
            // no tenant-owned values exist yet. Platform license settings stay global.
                foreach ([
                    'company',
                    'site',
                    'order_setup',
                    'otp',
                    'notification',
                    'cookies',
                    'theme',
                    'social_media',
                ] as $group) {
                    $tenantSettings = app(TenantSettings::class)->group($group);
                    if (blank($tenantSettings->all())) {
                        $legacySettings = Settings::group($group)->all();
                        if (filled($legacySettings)) {
                            $tenantSettings->set($legacySettings);
                        }
                    }
                }

                // Legacy mail settings lived in the generic settings repository.
            // Copy only the known SMTP keys into encrypted tenant options.
            $legacyMail = (array) Settings::group('mail')->all();
            foreach ([
                'mail_mailer',
                'mail_host',
                'mail_port',
                'mail_username',
                'mail_password',
                'mail_encryption',
                'mail_from_name',
                'mail_from_email',
            ] as $mailOption) {
                if (array_key_exists($mailOption, $legacyMail)) {
                    TenantGatewayOption::query()->firstOrCreate(
                        [
                            'tenant_id' => $tenant->getKey(),
                            'gateway_type' => 'mail',
                            'gateway_id' => 0,
                            'option' => $mailOption,
                        ],
                        ['value' => $legacyMail[$mailOption] === null ? null : (string) $legacyMail[$mailOption]]
                    );
                }
                }
            } finally {
                $tenantContext->clear();
            }

            $this->info(sprintf(
                'Tenant #1 is %s (ID %d, status: %s).',
                $tenant->name,
                $tenant->getKey(),
                $tenant->status
            ));

            foreach ($counts as $table => $count) {
                $this->line(sprintf('%s: %d legacy rows assigned', $table, $count));
            }

            $this->warn('Tenant remains in provisioning state. Verify domains, app installations, settings, media and row-count reconciliation before activation.');
            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
