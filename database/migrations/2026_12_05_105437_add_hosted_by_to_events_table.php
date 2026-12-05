<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('hosted_by')->nullable();
        });

        DB::table('events')->update([
            'hosted_by' => DB::raw('(SELECT name FROM users WHERE users.id = events.created_by)'),
        ]);

        Schema::table('events', function (Blueprint $table) {
            $table->string('hosted_by')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('hosted_by');
        });
    }
};
