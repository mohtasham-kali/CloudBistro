<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $name = trim((string) env('TENANT_ONE_NAME', config('app.name', 'Restaurant #1')));
        $slug = Str::slug((string) env('TENANT_ONE_SLUG', 'restaurant-1'));
        $tenant = Tenant::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $name !== '' ? $name : 'Restaurant #1', 'status' => Tenant::STATUS_PROVISIONING]
        );

        $tenantContext = app(TenantContext::class);
        $permissionRegistrar = app(PermissionRegistrar::class);
        $tenantContext->set($tenant);
        $permissionRegistrar->setPermissionsTeamId($tenant->getKey());

        try {
            $this->call(MenuTableSeeder::class);
            $this->call(MenuTemplateTableSeeder::class);
            $this->call(MenuSectionTableSeeder::class);
            $this->call(PermissionTableSeeder::class);
            $this->call(RoleTableSeeder::class);
            $this->call(CompanyTableSeeder::class);
            $this->call(SiteTableSeeder::class);
            $this->call(PaymentGatewayTableSeederVersionOne::class);
            $this->call(SmsGatewayTableSeederVersionOne::class);
            $this->call(SocialLoginTableSeeder::class);
            $this->call(LanguageTableSeeder::class);
            $this->call(CurrencyTableSeeder::class);
            $this->call(BranchTableSeeder::class);
            $this->call(UserTableSeeder::class);
            $this->call(RolePermissionTableSeeder::class);
            $this->call(MailTableSeeder::class);
            $this->call(OrderSetupTableSeeder::class);
            $this->call(OtpTableSeeder::class);
            $this->call(NotificationTableSeeder::class);
            $this->call(NotificationAlertTableSeeder::class);
            $this->call(CookiesTableSeeder::class);
            $this->call(ThemeTableSeeder::class);
            $this->call(LicenseTableSeeder::class);
            $this->call(KioskMachineTableSeeder::class);
            $this->call(SocialMediaTableSeeder::class);
            $this->call(AnalyticTableSeeder::class);
            $this->call(TaxTableSeeder::class);
            $this->call(PageTableSeeder::class);
            $this->call(SliderTableSeeder::class);
            $this->call(ItemCategoryTableSeeder::class);
            $this->call(ItemAttributeTableSeeder::class);
            $this->call(TimeSlotTableSeeder::class);
            $this->call(PaymentGatewayDataTableSeeder::class);
            $this->call(TenantGatewayOptionTableSeeder::class);
            $this->call(ItemTableSeeder::class);
            $this->call(ItemVariationTableSeeder::class);
            $this->call(ItemExtraTableSeeder::class);
            $this->call(ItemAddonTableSeeder::class);
            $this->call(OfferTableSeeder::class);
            $this->call(OfferItemTableSeeder::class);
            $this->call(CouponTableSeeder::class);
            $this->call(OrderTableSeeder::class);
            $this->call(OrderItemTableSeeder::class);
            $this->call(OrderCouponTableSeeder::class);
            $this->call(OrderAddressTableSeeder::class);
            $this->call(TransactionTableSeeder::class);
            $this->call(KdsOrderTableSeeder::class);
            $this->call(OrderTableSeederVersionTwo::class);
            $this->call(PushNotificationTableSeeder::class);
            $this->call(MessageTableSeeder::class);
            $this->call(MessageHistoryTableSeeder::class);
            $this->call(DiningTableTableSeeder::class);
            $this->call(AiAgentTableSeeder::class);
            $this->call(AiAgentDataTableSeeder::class);
            $this->call(SettingMenuTableSeeder::class);
        } finally {
            $permissionRegistrar->setPermissionsTeamId(null);
            $tenantContext->clear();
        }
    }
}