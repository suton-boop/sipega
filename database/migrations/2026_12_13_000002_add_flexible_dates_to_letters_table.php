<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            if (!Schema::hasColumn('letters', 'execution_date_mode')) {
                $table->string('execution_date_mode', 20)->default('range')->after('date_end');
            }
            if (!Schema::hasColumn('letters', 'execution_dates_list')) {
                $table->json('execution_dates_list')->nullable()->after('execution_date_mode');
            }
            if (!Schema::hasColumn('letters', 'activity_date_text')) {
                $table->string('activity_date_text')->nullable()->after('execution_dates_list');
            }
            if (!Schema::hasColumn('letters', 'custom_date_text')) {
                $table->string('custom_date_text')->nullable()->after('activity_date_text');
            }
        });

        Schema::table('letter_user', function (Blueprint $table) {
            if (!Schema::hasColumn('letter_user', 'execution_dates_list')) {
                $table->json('execution_dates_list')->nullable()->after('execution_dates');
            }
        });
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $cols = array_filter(['execution_date_mode', 'execution_dates_list', 'activity_date_text', 'custom_date_text'], fn ($c) => Schema::hasColumn('letters', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('letter_user', function (Blueprint $table) {
            if (Schema::hasColumn('letter_user', 'execution_dates_list')) {
                $table->dropColumn('execution_dates_list');
            }
        });
    }
};
