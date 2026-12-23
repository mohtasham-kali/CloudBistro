<?php

namespace App\Support\Platform;

use App\Models\PlatformAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlatformAudit
{
    public function record(string $action, ?Model $subject = null, array $metadata = [], ?int $tenantId = null): void
    {
        $request = app()->bound('request') ? request() : null;
        $admin = Auth::guard('platform_admin')->user();

        PlatformAuditLog::create([
            'platform_admin_id' => $admin?->id,
            'tenant_id' => $tenantId ?? ($subject && isset($subject->tenant_id) ? $subject->tenant_id : ($subject instanceof \App\Models\Tenant ? $subject->id : null)),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey() === null ? null : (string) $subject->getKey(),
            'metadata' => $metadata,
            'ip_address' => $request instanceof Request ? $request->ip() : null,
            'user_agent' => $request instanceof Request ? substr((string) $request->userAgent(), 0, 500) : null,
        ]);
    }
}
