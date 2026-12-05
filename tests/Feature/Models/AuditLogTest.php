<?php

namespace Tests\Feature\Models;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_masks_ipv4_and_ipv6_addresses_before_storage(): void
    {
        AuditLog::create([
            'action' => 'login',
            'ip_address' => '192.0.2.198',
        ]);
        AuditLog::create([
            'action' => 'login',
            'ip_address' => '2001:db8:abcd:1234:5678:9abc:def0:1234',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login',
            'ip_address' => '192.0.2.0',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login',
            'ip_address' => '2001:db8:abcd:1234::',
        ]);
    }

    public function test_rejects_invalid_ip_addresses(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AuditLog::create([
            'action' => 'login',
            'ip_address' => 'not-an-ip',
        ]);
    }
}
