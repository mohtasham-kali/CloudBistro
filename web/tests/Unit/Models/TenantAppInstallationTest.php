<?php

namespace Tests\Unit\Models;

use App\Models\TenantAppInstallation;
use PHPUnit\Framework\TestCase;

class TenantAppInstallationTest extends TestCase
{
    public function test_installation_credential_is_stored_only_as_a_hash(): void
    {
        $installation = new TenantAppInstallation();
        $installation->installation_key = 'installation-secret';

        $this->assertSame(
            hash('sha256', 'installation-secret'),
            $installation->getAttributes()['installation_key_hash']
        );
        $this->assertArrayNotHasKey('installation_key', $installation->getAttributes());
    }
}
