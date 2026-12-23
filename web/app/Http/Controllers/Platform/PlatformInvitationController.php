<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\TenantInvitation;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PlatformInvitationController extends Controller
{
    public function show(string $token)
    {
        $invitation = $this->findInvitation($token);
        abort_unless($invitation->isUsable(), 410, 'This invitation has expired or was already used.');
        abort_unless($invitation->tenant && $invitation->tenant->isActive(), 410, 'This restaurant is not active.');

        return view('platform.invitations.accept', ['invitation' => $invitation, 'token' => $token]);
    }

    public function accept(Request $request, string $token)
    {
        $invitation = $this->findInvitation($token);
        abort_unless($invitation->isUsable(), 410, 'This invitation has expired or was already used.');

        $tenant = $invitation->tenant;
        if (!$tenant || !$tenant->isActive()) {
            throw ValidationException::withMessages(['password' => 'This restaurant is not active. Contact Cloud Bistro support.']);
        }

        $data = $request->validate([
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $tenantContext = app(TenantContext::class);
        $registrar = app(PermissionRegistrar::class);
        $tenantContext->set($tenant);
        $registrar->setPermissionsTeamId($tenant->id);

        try {
            DB::transaction(function () use ($invitation, $data, $tenant): void {
                $existing = User::withoutGlobalScopes()
                    ->where('tenant_id', $tenant->id)
                    ->where('email', $invitation->email)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $existing->forceFill([
                        'name' => $invitation->name,
                        'password' => Hash::make($data['password']),
                        'status' => 5,
                        'email_verified_at' => $existing->email_verified_at ?? now(),
                    ])->save();
                    $user = $existing;
                } else {
                    $user = User::create([
                        'tenant_id' => $tenant->id,
                        'name' => $invitation->name,
                        'username' => Str::slug($invitation->name).'-'.Str::lower(Str::random(6)),
                        'email' => $invitation->email,
                        'password' => Hash::make($data['password']),
                        'branch_id' => 0,
                        'is_guest' => 0,
                        'status' => 5,
                        'email_verified_at' => now(),
                    ]);
                }

                $teamKey = config('permission.column_names.team_foreign_key', 'tenant_id');
                $roleName = $invitation->role === 'owner' ? 'Owner' : 'Admin';
                $role = Role::query()->firstOrNew([
                    $teamKey => $tenant->id,
                    'name' => $roleName,
                    'guard_name' => 'web',
                ]);
                $role->forceFill([
                    $teamKey => $tenant->id,
                    'name' => $roleName,
                    'guard_name' => 'web',
                ])->save();

                // New tenants need a usable restaurant administrator role.
                // This permission set is scoped to the restaurant team and web guard.
                $role->syncPermissions(Permission::where('guard_name', 'web')->get());
                $user->assignRole($role);
                $invitation->forceFill(['accepted_at' => now()])->save();
            });
        } finally {
            $registrar->setPermissionsTeamId(null);
            $tenantContext->clear();
        }

        return redirect()->route('platform.invitation.accepted');
    }

    public function accepted()
    {
        return response('<h1>Invitation accepted</h1><p>Your restaurant account is ready. You can now sign in through your restaurant app or dashboard.</p>', 200)
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function findInvitation(string $token): TenantInvitation
    {
        return TenantInvitation::with(['tenant' => fn ($query) => $query->withTrashed()])
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();
    }
}
