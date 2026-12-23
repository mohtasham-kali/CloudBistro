<?php

namespace App\Services;

use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Closure;
use LogicException;
use Spatie\Permission\PermissionRegistrar;

class TenantEventContext
{
    public function __construct(
        private TenantContext $context,
        private PermissionRegistrar $permissionRegistrar
    ) {
    }

    public function run(?int $tenantId, Closure $callback): mixed
    {
        if ($tenantId === null) {
            throw new LogicException('Tenant ID is required for background event execution.');
        }

        $current = $this->context->current();
        if ($current !== null) {
            if ((int) $current->getKey() !== $tenantId) {
                throw new LogicException('Event tenant does not match the active tenant context.');
            }

            $this->permissionRegistrar->setPermissionsTeamId($tenantId);
            return $callback();
        }

        $tenant = Tenant::query()
            ->whereKey($tenantId)
            ->where('status', Tenant::STATUS_ACTIVE)
            ->firstOrFail();

        $this->context->set($tenant);
        $this->permissionRegistrar->setPermissionsTeamId($tenantId);

        try {
            return $callback();
        } finally {
            $this->permissionRegistrar->setPermissionsTeamId(null);
            $this->context->clear();
        }
    }
}
