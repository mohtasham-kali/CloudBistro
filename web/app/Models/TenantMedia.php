<?php

namespace App\Models;

use App\Support\Tenancy\PolymorphicTenantResolver;
use App\Support\Tenancy\TenantContext;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use LogicException;
use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;

class TenantMedia extends SpatieMedia
{
    use BelongsToTenant;

    protected static function booted(): void
    {
        static::creating(function (self $media): void {
            $tenant = app(TenantContext::class)->requireCurrent();
            $modelClass = Relation::getMorphedModel((string) $media->model_type) ?: (string) $media->model_type;

            if (!class_exists($modelClass) || !is_subclass_of($modelClass, Model::class)) {
                throw new LogicException('Media must belong to a registered tenant-owned model.');
            }

            $owner = $modelClass::withoutGlobalScopes()->find($media->model_id);
            $ownerTenantId = $owner
                ? app(PolymorphicTenantResolver::class)->resolve($owner)
                : null;

            if ($ownerTenantId === null || $ownerTenantId !== (int) $tenant->getKey()) {
                throw new LogicException('Media owner must belong to the active tenant.');
            }
        });
    }
}
