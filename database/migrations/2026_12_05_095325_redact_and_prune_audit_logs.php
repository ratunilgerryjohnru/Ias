<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('audit_logs')
            ->where('created_at', '<', now()->subDays(30))
            ->delete();

        DB::table('audit_logs')
            ->where('action', 'login_failed')
            ->update(['details' => 'Failed login attempt']);

        DB::table('audit_logs')
            ->where('action', 'registration_create')
            ->update(['details' => 'Event registration created']);

        DB::table('audit_logs')
            ->whereNotNull('ip_address')
            ->orderBy('id')
            ->chunkById(100, function ($logs): void {
                foreach ($logs as $log) {
                    $packedAddress = inet_pton($log->ip_address);
                    if ($packedAddress === false) {
                        $maskedAddress = null;
                    } else {
                        $prefixLength = strlen($packedAddress) === 4 ? 3 : 8;
                        $maskedAddress = inet_ntop(
                            substr($packedAddress, 0, $prefixLength)
                            .str_repeat("\0", strlen($packedAddress) - $prefixLength)
                        ) ?: null;
                    }

                    DB::table('audit_logs')
                        ->where('id', $log->id)
                        ->update(['ip_address' => $maskedAddress]);
                }
            });
    }

    /**
     * Anonymized and deleted audit data cannot be restored.
     */
    public function down(): void {}
};
