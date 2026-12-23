<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

class PolymorphicTenantResolver
{
    public function resolve(Model $model, int $depth = 0): ?int
    {
        if ($depth > 3) {
            return null;
        }

        if ($model instanceof Tenant) {
            return (int) $model->getKey();
        }

        $attributes = $model->getAttributes();
        if (array_key_exists('tenant_id', $attributes) && (int) $attributes['tenant_id'] > 0) {
            return (int) $attributes['tenant_id'];
        }

        $ownerType = $attributes['settingable_type'] ?? null;
        $ownerId = $attributes['settingable_id'] ?? null;
        if (!is_string($ownerType) || $ownerType === '' || !$ownerId) {
            return null;
        }

        $ownerClass = Relation::getMorphedModel($ownerType) ?: $ownerType;
        if (!class_exists($ownerClass) || !is_subclass_of($ownerClass, Model::class)) {
            return null;
        }

        $owner = $ownerClass::withoutGlobalScopes()->find($ownerId);

        return $owner ? $this->resolve($owner, $depth + 1) : null;
    }
}
