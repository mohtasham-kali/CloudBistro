<?php

namespace App\Traits;

use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $tenant = app(TenantContext::class)->current();

            if ($tenant === null) {
                // Tenant-owned records must never become globally visible merely
                // because a route, job, or console path forgot to establish context.
                $builder->whereRaw('1 = 0');
                return;
            }

            $builder->where(
                $builder->getModel()->qualifyColumn('tenant_id'),
                $tenant->getKey()
            );
        });

        static::creating(function (Model $model): void {
            $tenant = app(TenantContext::class)->current();

            if ($tenant === null) {
                throw new LogicException('A trusted tenant context is required to create tenant-owned records.');
            }

            if ($model->tenant_id !== null && (int) $model->tenant_id !== (int) $tenant->getKey()) {
                throw new LogicException('A record cannot be created for a different tenant.');
            }

            $model->tenant_id = $tenant->getKey();
        });

        $assertCurrentTenantOwnsModel = static function (Model $model): void {
            $tenant = app(TenantContext::class)->current();

            if ($tenant === null || (int) $model->tenant_id !== (int) $tenant->getKey()) {
                throw new LogicException('A trusted matching tenant context is required to mutate tenant-owned records.');
            }
        };

        static::updating($assertCurrentTenantOwnsModel);
        static::deleting($assertCurrentTenantOwnsModel);
        static::registerModelEvent('restoring', $assertCurrentTenantOwnsModel);
    }
}
