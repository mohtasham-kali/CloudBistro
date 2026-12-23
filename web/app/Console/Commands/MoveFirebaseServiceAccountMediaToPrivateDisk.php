<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use App\Models\TenantMedia;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use RuntimeException;

class MoveFirebaseServiceAccountMediaToPrivateDisk extends Command
{
    protected $signature = 'media:secure-firebase-credentials';
    protected $description = 'Move existing Firebase service-account media from the public disk to private local storage';

    public function handle(): int
    {
        $publicDisk = Storage::disk('public');
        $privateDisk = Storage::disk('local');
        $moved = 0;
        $tenantContext = app(TenantContext::class);

        TenantMedia::withoutGlobalScopes()
            ->where('collection_name', 'notification-file')
            ->where('disk', 'public')
            ->chunkById(100, function ($mediaItems) use ($publicDisk, $privateDisk, &$moved): void {
                foreach ($mediaItems as $media) {
                    $tenant = Tenant::query()->findOrFail((int) $media->tenant_id);
                    $tenantContext->set($tenant);
                    try {
                        $relativePath = $media->getPathRelativeToRoot();

                        if (!$publicDisk->exists($relativePath)) {
                            throw new RuntimeException("Missing public Firebase credential media: {$media->getKey()}");
                        }

                        $contents = $publicDisk->get($relativePath);
                        if (!$privateDisk->put($relativePath, $contents)) {
                            throw new RuntimeException("Could not secure Firebase credential media: {$media->getKey()}");
                        }

                        $media->disk = 'local';
                        if ($media->conversions_disk === 'public') {
                            $media->conversions_disk = 'local';
                        }
                        $media->save();

                        $publicDisk->delete($relativePath);
                        $moved++;
                    } finally {
                        $tenantContext->clear();
                    }
                }
            });

        $this->info("Moved {$moved} Firebase service-account file(s) to private storage.");

        return self::SUCCESS;
    }
}
