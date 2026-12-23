<?php

namespace Database\Seeders;

use App\Models\PaymentGateway;
use App\Models\SmsGateway;
use App\Models\SocialLogin;
use App\Models\TenantGatewayOption;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

class TenantGatewayOptionTableSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = app(TenantContext::class)->requireCurrent()->getKey();

        foreach ([
            'payment' => PaymentGateway::class,
            'sms' => SmsGateway::class,
            'social_login' => SocialLogin::class,
        ] as $gatewayType => $modelClass) {
            foreach ($modelClass::query()->with('gatewayOptions')->get() as $gateway) {
                $statusOption = $gatewayType === 'social_login'
                    ? 'status'
                    : $gateway->slug . '_status';

                TenantGatewayOption::query()->firstOrCreate(
                    [
                        'tenant_id' => $tenantId,
                        'gateway_type' => $gatewayType,
                        'gateway_id' => $gateway->getKey(),
                        'option' => $statusOption,
                    ],
                    ['value' => (string) $gateway->status]
                );

                foreach ($gateway->gatewayOptions as $option) {
                    TenantGatewayOption::query()->firstOrCreate(
                        [
                            'tenant_id' => $tenantId,
                            'gateway_type' => $gatewayType,
                            'gateway_id' => $gateway->getKey(),
                            'option' => $option->option,
                        ],
                        ['value' => $option->value === null ? null : (string) $option->value]
                    );
                }
            }
        }
    }
}
