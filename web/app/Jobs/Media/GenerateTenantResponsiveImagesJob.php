<?php

namespace App\Jobs\Media;

use App\Models\TenantMedia;
use App\Services\TenantEventContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use LogicException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\ResponsiveImages\ResponsiveImageGenerator;

class GenerateTenantResponsiveImagesJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public $deleteWhenMissingModels = true;

    private int $tenantId;
    private int $mediaId;

    public function __construct(Media $media)
    {
        $this->tenantId = (int) ($media->tenant_id ?? 0);
        $this->mediaId = (int) $media->getKey();

        if ($this->tenantId < 1 || $this->mediaId < 1) {
            throw new LogicException('Tenant-owned responsive image generation requires a tenant and media ID.');
        }
    }

    public function handle(): bool
    {
        return app(TenantEventContext::class)->run($this->tenantId, function (): bool {
            $media = TenantMedia::query()->find($this->mediaId);
            if (!$media) {
                return true;
            }

            app(ResponsiveImageGenerator::class)->generateResponsiveImages($media);

            return true;
        });
    }
}
