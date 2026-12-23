<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\LicenseRequest;
use App\Services\LicenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PlatformLicenseController extends Controller
{
    public function show(): View
    {
        // The platform license is write-only; the secret is never rendered back to the browser.
        // Avoid resolving the EnvEditor/settings service just to display the static form.
        return view('platform.license', ['license' => []]);
    }

    public function update(LicenseRequest $request, LicenseService $licenses): RedirectResponse
    {
        $licenses->update($request);

        return redirect()->route('platform.license.index')->with('status', 'Platform license updated.');
    }
}
