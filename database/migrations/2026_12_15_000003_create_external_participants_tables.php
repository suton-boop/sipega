<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nip', 60)->nullable();
            $table->string('golongan', 100)->nullable();
            $table->string('position', 180)->nullable();
            $table->string('institution', 180)->nullable();
            $table->timestamps();
        });

        Schema::create('letter_external_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_id')->constrained('letters')->cascadeOnDelete();
            $table->foreignId('external_partner_id')->nullable()->constrained('external_partners')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('name');
            $table->string('nip', 60)->nullable();
            $table->string('golongan', 100)->nullable();
            $table->string('position', 180)->nullable();
            $table->string('institution', 180)->nullable();
            $table->string('custom_role', 80)->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->string('city_destination', 150)->nullable();
            $table->text('venue')->nullable();
            $table->string('execution_dates', 255)->nullable();
            $table->json('execution_dates_list')->nullable();
            $table->string('person_in_charge', 180)->nullable();
            $table->timestamps();
        });

        if (!Schema::hasColumn('letter_user', 'sort_order')) {
            Schema::table('letter_user', function (Blueprint $table) {
                $table->unsignedInteger('sort_order')->default(0)->after('person_in_charge');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_external_participants');
        Schema::dropIfExists('external_partners');

        if (Schema::hasColumn('letter_user', 'sort_order')) {
            Schema::table('letter_user', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }
    }
};
