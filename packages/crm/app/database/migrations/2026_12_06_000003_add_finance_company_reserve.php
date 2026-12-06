<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        if (! Schema::hasColumn('billing_settings', 'company_reserve_bps')) {
            Schema::table('billing_settings', function (Blueprint $table) {
                $table->integer('company_reserve_bps')->default(0);
            });
        }

        if (! Schema::hasColumn('finance_months', 'reserve_cents')) {
            Schema::table('finance_months', function (Blueprint $table) {
                $table->bigInteger('reserve_cents')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        if (Schema::hasColumn('finance_months', 'reserve_cents')) {
            Schema::table('finance_months', function (Blueprint $table) {
                $table->dropColumn('reserve_cents');
            });
        }

        if (Schema::hasColumn('billing_settings', 'company_reserve_bps')) {
            Schema::table('billing_settings', function (Blueprint $table) {
                $table->dropColumn('company_reserve_bps');
            });
        }
    }
};
