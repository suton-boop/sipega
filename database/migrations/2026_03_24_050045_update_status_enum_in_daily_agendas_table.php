<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE daily_agendas MODIFY COLUMN status ENUM('Draft', 'Submitted', 'Late', 'Verified', 'Revised') DEFAULT 'Draft'");
        } else {
            Schema::table('daily_agendas', function (Blueprint $table) {
                $table->string('status', 30)->default('Draft')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE daily_agendas MODIFY COLUMN status ENUM('Draft', 'Submitted', 'Late') DEFAULT 'Draft'");
        }
    }
};
