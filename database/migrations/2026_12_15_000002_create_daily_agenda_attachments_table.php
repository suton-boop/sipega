<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_agenda_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_agenda_item_id')->constrained('daily_agenda_items')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('extension', 16);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->boolean('merge_into_pdf')->default(false);
            $table->string('merge_status', 32)->default('separate');
            $table->string('merge_note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_agenda_attachments');
    }
};
