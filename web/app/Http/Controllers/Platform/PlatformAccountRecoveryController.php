<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use App\Support\Platform\PlatformAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class PlatformAccountRecoveryController extends Controller
{
    public function send(Request $request, int $tenantId, int $userId, PlatformAudit $audit)
    {
        $tenant = Tenant::findOrFail($tenantId);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($tenant->id);
        try {
            $account = User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->findOrFail($userId);
        } finally {
            $registrar->setPermissionsTeamId(null);
        }
        abort_unless($account->email, 422, 'This account has no email address for recovery.');

        $token = Str::random(64);
        cache()->put('platform-recovery:'.hash('sha256', $token), [
            'user_id' => $account->id,
            'tenant_id' => $tenant->id,
        ], now()->addMinutes(30));

        $audit->record('tenant.user.recovery_requested', $account, [], $tenant->id);
        $url = route('platform.invitations.recover', ['token' => $token]);
        \Illuminate\Support\Facades\Mail::raw(
            "A Cloud Bistro administrator requested account recovery. Use this one-time link within 30 minutes: {$url}",
            fn ($message) => $message->to($account->email)->subject('Cloud Bistro account recovery')
        );

        return back()->with('status', 'A one-time recovery link has been emailed to the account owner.');
    }

    public function show(string $token)
    {
        abort_unless(cache()->has('platform-recovery:'.hash('sha256', $token)), 410, 'This recovery link is invalid or expired.');
        return view('platform.invitations.recover', compact('token'));
    }

    public function complete(Request $request, string $token)
    {
        $key = 'platform-recovery:'.hash('sha256', $token);
        $recovery = cache()->pull($key);
        abort_unless(is_array($recovery), 410, 'This recovery link is invalid or expired.');

        $data = $request->validate(['password' => ['required', 'string', 'min:12', 'confirmed']]);
        $tenant = Tenant::findOrFail($recovery['tenant_id']);
        $context = app(TenantContext::class);
        $context->set($tenant);
        try {
            $account = User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->findOrFail($recovery['user_id']);
            $account->forceFill(['password' => Hash::make($data['password']), 'status' => 5])->save();
            $account->tokens()->delete();
        } finally {
            $context->clear();
        }

        return redirect()->route('platform.invitation.accepted');
    }
}
