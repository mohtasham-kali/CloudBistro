<?php

namespace App\Events;

use App\Support\Tenancy\TenantContext;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SendEmailVerification
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $info;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($info)
    {
        $this->info = is_array($info) ? $info : (array) $info;
        $this->info['tenant_id'] ??= app(TenantContext::class)->id();
    }
}
