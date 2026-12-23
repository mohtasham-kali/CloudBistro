<?php

namespace Database\Seeders;

use App\Models\TenantGatewayOption;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

class MailTableSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = app(TenantContext::class)->requireCurrent()->getKey();

        foreach ([
            'mail_mailer' => 'smtp',
            'mail_host' => '',
            'mail_port' => '',
            'mail_username' => '',
            'mail_password' => '',
            'mail_encryption' => '',
            'mail_from_name' => '',
            'mail_from_email' => '',
        ] as $option => $value) {
            TenantGatewayOption::query()->firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'gateway_type' => 'mail',
                    'gateway_id' => 0,
                    'option' => $option,
                ],
                ['value' => $value]
            );
        }
    }
}
