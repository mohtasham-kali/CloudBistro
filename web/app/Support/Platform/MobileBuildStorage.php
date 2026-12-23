<?php

namespace App\Support\Platform;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class MobileBuildStorage
{
    public static function disk()
    {
        return self::diskFor(self::driver());
    }

    public static function diskFor(?string $driver, ?string $root = null)
    {
        if ($driver !== 's3') {
            return Storage::disk('local');
        }

        $read = static function (string $key, mixed $default = null): mixed {
            $value = PlatformSetting::where('key', $key)->first()?->value;
            return ($value === null || $value === '') ? $default : $value;
        };
        $secret = Crypt::decryptString((string) $read('mobile_s3_secret'));
        config(['filesystems.disks.mobile_s3' => [
            'driver' => 's3',
            'key' => Crypt::decryptString((string) $read('mobile_s3_key')),
            'secret' => $secret,
            'region' => $read('mobile_s3_region'),
            'bucket' => $read('mobile_s3_bucket'),
            'root' => trim((string) ($root ?? $read('mobile_s3_root', 'cloudbistro')), '/'),
            'visibility' => 'private',
            'throw' => true,
        ]]);
        return Storage::disk('mobile_s3');
    }

    public static function driver(): string
    {
        $driver = PlatformSetting::where('key', 'mobile_storage_driver')->first()?->value;
        return $driver === 's3' ? 's3' : 'local';
    }

    public static function isConfigured(): bool
    {
        return self::isConfiguredFor(self::driver());
    }

    public static function isConfiguredFor(?string $driver): bool
    {
        if ($driver !== 's3') {
            return true;
        }
        foreach (['mobile_s3_key', 'mobile_s3_secret', 'mobile_s3_region', 'mobile_s3_bucket'] as $key) {
            $value = PlatformSetting::where('key', $key)->first()?->value;
            if (!is_string($value) || $value === '') {
                return false;
            }
        }
        return true;
    }
}
