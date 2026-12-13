<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meeting_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('meeting_id')->nullable()->constrained('meetings')->nullOnDelete();
            $table->string('number')->nullable();
            $table->string('title');
            $table->date('meeting_date');
            $table->string('start_time', 30)->nullable();
            $table->string('end_time', 30)->nullable();
            $table->string('location')->nullable();
            $table->string('chairperson')->nullable();
            $table->string('notulis_name')->nullable();
            $table->string('notulis_nip', 50)->nullable();
            $table->json('participants')->nullable();
            $table->text('agenda')->nullable();
            $table->longText('discussion');
            $table->text('decisions')->nullable();
            $table->json('follow_ups')->nullable();
            $table->string('status', 20)->default('Draft');
            $table->boolean('is_shared')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'meeting_date']);
            $table->index(['is_shared', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_notes');
    }
};
