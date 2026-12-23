<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;
use LogicException;

class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(Tenant $tenant): void
    {
        if ($this->tenant !== null && $this->tenant->isNot($tenant)) {
            throw new LogicException('Tenant context cannot be replaced during a request.');
        }

        $this->tenant = $tenant;
    }

    public function current(): ?Tenant
    {
        return $this->tenant;
    }

    public function requireCurrent(): Tenant
    {
        return $this->tenant ?? throw new LogicException('A trusted tenant context is required.');
    }

    public function id(): ?int
    {
        return $this->tenant?->getKey();
    }

    public function clear(): void
    {
        $this->tenant = null;
    }
}
