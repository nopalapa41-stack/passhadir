<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('late_tolerance_enabled')->default(true)->after('late_cutoff_minutes');
            $table->boolean('daily_recap_enabled')->default(false)->after('late_tolerance_enabled');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('passcode_expiration_seconds')->default(300)->change();
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->boolean('is_late')->default(false)->after('status');
        });

        DB::table('settings')
            ->whereNotIn('passcode_expiration_seconds', [180, 300, 600, 900])
            ->update(['passcode_expiration_seconds' => 300]);
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('is_late');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['late_tolerance_enabled', 'daily_recap_enabled']);
            $table->unsignedSmallInteger('passcode_expiration_seconds')->default(30)->change();
        });
    }
};
