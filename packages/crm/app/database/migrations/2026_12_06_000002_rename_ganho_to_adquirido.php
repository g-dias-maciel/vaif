<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rename the won stage label from "Ganho" to "Adquirido" (the key stays
 * `ganho`, so handoff, imports and `isClient()` keep working).
 *
 * Mirror of `packages/crm/db/migrations/0052_rename_ganho_to_adquirido.sql`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        DB::table('prospect_stages')->where('key', 'ganho')->update(['label_pt' => 'Adquirido']);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        DB::table('prospect_stages')->where('key', 'ganho')->update(['label_pt' => 'Ganho']);
    }
};
