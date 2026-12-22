<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * HR asked for the Proxy Approver staleness threshold to go as low as
     * "near-instant" (minutes) rather than whole days — the old column couldn't
     * express that. Converts the existing value 1:1 (days -> minutes) so nobody's
     * configured threshold silently changes meaning; what's "near-instant" from
     * here is a deliberate value someone types into Maintenance afterward, not a
     * default this migration pushes.
     */
    public function up(): void
    {
        Schema::table('proxy_approver_settings', function (Blueprint $table) {
            $table->unsignedInteger('threshold_minutes')->default(20160)->after('threshold_days'); // 14 days
        });

        DB::table('proxy_approver_settings')->update([
            'threshold_minutes' => DB::raw('threshold_days * 1440'),
        ]);

        Schema::table('proxy_approver_settings', function (Blueprint $table) {
            $table->dropColumn('threshold_days');
        });
    }

    public function down(): void
    {
        Schema::table('proxy_approver_settings', function (Blueprint $table) {
            $table->unsignedInteger('threshold_days')->default(14)->after('enabled');
        });

        DB::table('proxy_approver_settings')->update([
            'threshold_days' => DB::raw('threshold_minutes DIV 1440'),
        ]);

        Schema::table('proxy_approver_settings', function (Blueprint $table) {
            $table->dropColumn('threshold_minutes');
        });
    }
};
