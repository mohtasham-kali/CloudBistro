<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class BrandAssetController extends Controller
{
    public function platformLogo(): BinaryFileResponse
    {
        return $this->serve('platform-logo.png');
    }

    public function appLogo(): BinaryFileResponse
    {
        return $this->serve('app_logo.png');
    }

    private function serve(string $file): BinaryFileResponse
    {
        // Fixed repository-owned public assets; never accept a caller-supplied path.
        $path = public_path('images/' . $file);
        if (!is_file($path)) {
            throw new NotFoundHttpException('Brand asset not found.');
        }

        return response()->file($path, [
            'Cache-Control' => 'public, max-age=86400, stale-while-revalidate=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
