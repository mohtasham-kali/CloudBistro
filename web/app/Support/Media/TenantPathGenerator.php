<?php

namespace App\Support\Media;

use LogicException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\DefaultPathGenerator;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

class TenantPathGenerator implements PathGenerator
{
    private DefaultPathGenerator $legacy;

    public function __construct()
    {
        $this->legacy = new DefaultPathGenerator();
    }

    public function getPath(Media $media): string
    {
        return $this->basePath($media);
    }

    public function getPathForConversions(Media $media): string
    {
        return $this->basePath($media) . 'conversions/';
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->basePath($media) . 'responsive-images/';
    }

    private function basePath(Media $media): string
    {
        $tenantId = (int) ($media->tenant_id ?? 0);
        if ($tenantId < 1) {
            throw new LogicException('Tenant-owned media cannot be stored without a tenant ID.');
        }

        // Tenant #1 keeps its historical media paths so existing public URLs
        // continue to work. Every new tenant receives a physically separate prefix.
        if ($tenantId === (int) config('media-library.legacy_tenant_id', 1)) {
            return $this->legacy->getPath($media);
        }

        return 'tenants/' . $tenantId . '/media/' . $media->getKey() . '/';
    }
}
