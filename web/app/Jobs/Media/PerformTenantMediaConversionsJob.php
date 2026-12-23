<?php

namespace App\Jobs\Media;

use App\Models\TenantMedia;
use App\Services\TenantEventContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use LogicException;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PerformTenantMediaConversionsJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public $deleteWhenMissingModels = true;

    private int $tenantId;
    private int $mediaId;

    public function __construct(
        private ConversionCollection $conversions,
        Media $media,
        private bool $onlyMissing = false,
    ) {
        $this->tenantId = (int) ($media->tenant_id ?? 0);
        $this->mediaId = (int) $media->getKey();

        if ($this->tenantId < 1 || $this->mediaId < 1) {
            throw new LogicException('Tenant-owned media conversion requires a tenant and media ID.');
        }
    }

    public function handle(FileManipulator $fileManipulator): bool
    {
        return app(TenantEventContext::class)->run($this->tenantId, function () use ($fileManipulator): bool {
            $media = TenantMedia::query()->find($this->mediaId);
            if (!$media) {
                return true;
            }

            $fileManipulator->performConversions($this->conversions, $media, $this->onlyMissing);

            return true;
        });
    }
}
