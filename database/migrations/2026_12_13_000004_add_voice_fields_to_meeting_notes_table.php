<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meeting_notes', function (Blueprint $table) {
            $table->longText('raw_transcript')->nullable()->after('agenda');
            $table->string('audio_path')->nullable()->after('is_shared');
        });
    }

    public function down(): void
    {
        Schema::table('meeting_notes', function (Blueprint $table) {
            $table->dropColumn(['raw_transcript', 'audio_path']);
        });
    }
};
