<?php

namespace Tests\Unit\Models;

use App\Models\TenantDomain;
use PHPUnit\Framework\TestCase;

class TenantDomainTest extends TestCase
{
    public function test_domain_is_normalized_and_hashed(): void
    {
        $domain = new TenantDomain();
        $domain->domain = '  WWW.Example.COM.  ';

        $this->assertSame('www.example.com', $domain->getAttributes()['domain']);
        $this->assertSame(hash('sha256', 'www.example.com'), $domain->getAttributes()['domain_hash']);
    }

    public function test_verification_token_is_stored_only_as_a_hash(): void
    {
        $domain = new TenantDomain();
        $domain->verification_token = 'one-time-verification-secret';

        $this->assertSame(
            hash('sha256', 'one-time-verification-secret'),
            $domain->getAttributes()['verification_token_hash']
        );
        $this->assertArrayNotHasKey('verification_token', $domain->getAttributes());
    }
}
