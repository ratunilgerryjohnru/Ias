<?php

namespace Tests\Feature\Console\Commands;

use App\Models\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurgeAuditLogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_purge_removes_records_older_than_30_days_and_keeps_recent_records(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-06-01 12:00:00'));

        $expiredLog = AuditLog::create(['action' => 'login']);
        $expiredLog->forceFill(['created_at' => now()->subDays(31)])->save();

        $recentLog = AuditLog::create(['action' => 'login']);

        $this->artisan('audit-logs:purge')
            ->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['id' => $expiredLog->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $recentLog->id]);
    }
}
