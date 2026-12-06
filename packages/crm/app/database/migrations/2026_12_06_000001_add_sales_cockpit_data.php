<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sales cockpit data: call outcomes, reminder tracking, the WhatsApp
 * "conversation started" gate and the reactivation queue state.
 *
 * Mirror of `packages/crm/db/migrations/0051_sales_cockpit.sql` for the SQLite
 * test schema; production Postgres is owned by the SQL migration.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'call_outcome',        // scheduled | attended | no_show | rescheduled | cancelled
        'call_outcome_at',
        'reminded_at',
        'chat_started_at',     // safety gate: a WhatsApp conversation already exists
        'reactivation_status', // queued | contacted | reactivated
        'last_outreach_at',
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        foreach (self::COLUMNS as $column) {
            if (Schema::hasColumn('prospects', $column)) {
                continue;
            }

            Schema::table('prospects', function (Blueprint $table) use ($column) {
                if (str_ends_with($column, '_at')) {
                    $table->timestamp($column)->nullable();
                } else {
                    $table->string($column, 32)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        foreach (self::COLUMNS as $column) {
            if (Schema::hasColumn('prospects', $column)) {
                Schema::table('prospects', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
