<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            if (!Schema::hasColumn('meetings', 'mode')) {
                $table->string('mode', 16)->default('luring')->after('target_type');
            }
            if (!Schema::hasColumn('meetings', 'meeting_link')) {
                $table->string('meeting_link', 500)->nullable()->after('location_name');
            }
            if (!Schema::hasColumn('meetings', 'redeem_code')) {
                $table->string('redeem_code', 32)->nullable()->unique()->after('current_qr_token');
            }
            if (!Schema::hasColumn('meetings', 'redeem_expires_at')) {
                $table->timestamp('redeem_expires_at')->nullable()->after('redeem_code');
            }
        });

        Schema::table('meeting_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('meeting_logs', 'attendance_mode')) {
                $table->string('attendance_mode', 16)->default('luring')->after('is_valid');
            }
            if (!Schema::hasColumn('meeting_logs', 'redeem_code_used')) {
                $table->string('redeem_code_used', 32)->nullable()->after('attendance_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('meeting_logs', function (Blueprint $table) {
            $cols = ['attendance_mode', 'redeem_code_used'];
            $existing = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('meeting_logs', $c)));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });

        Schema::table('meetings', function (Blueprint $table) {
            if (Schema::hasColumn('meetings', 'redeem_code')) {
                $table->dropUnique(['redeem_code']);
            }
            $cols = ['mode', 'meeting_link', 'redeem_code', 'redeem_expires_at'];
            $existing = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('meetings', $c)));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
