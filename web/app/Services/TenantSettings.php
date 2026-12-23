<?php

namespace App\Services;

use App\Support\Tenancy\TenantContext;
use Dipokhalder\Settings\Settings;

class TenantSettings
{
    public function __construct(private TenantContext $tenantContext)
    {
    }

    public function group(string $name): Settings
    {
        return settings()->for($this->tenantContext->requireCurrent())->group($name);
    }
}
