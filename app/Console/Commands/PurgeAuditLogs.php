<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('audit-logs:purge')]
#[Description('Delete audit log records older than 30 days')]
class PurgeAuditLogs extends Command
{
    public function handle(): int
    {
        $deleted = AuditLog::query()
            ->where('created_at', '<', now()->subDays(30))
            ->delete();

        $this->info("Deleted {$deleted} expired audit log entries.");

        return self::SUCCESS;
    }
}
