<?php

namespace App\Services;

class SettingService
{
    public function __construct(private TenantSettings $tenantSettings)
    {
    }

    public function list(): array
    {
        $array = [];
        foreach (['company', 'site', 'theme', 'otp', 'social_media', 'order_setup', 'notification', 'cookies'] as $group) {
            $array = array_merge($array, $this->tenantSettings->group($group)->all());
        }

        return $array;
    }
}
