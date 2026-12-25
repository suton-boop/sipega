<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_agenda_attachments', function (Blueprint $table) {
            if (!Schema::hasColumn('daily_agenda_attachments', 'attachment_type')) {
                $table->string('attachment_type', 16)->default('file')->after('user_id');
            }
            if (!Schema::hasColumn('daily_agenda_attachments', 'external_url')) {
                $table->text('external_url')->nullable()->after('stored_path');
            }
            $table->string('stored_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('daily_agenda_attachments', function (Blueprint $table) {
            $dropCols = [];
            if (Schema::hasColumn('daily_agenda_attachments', 'attachment_type')) {
                $dropCols[] = 'attachment_type';
            }
            if (Schema::hasColumn('daily_agenda_attachments', 'external_url')) {
                $dropCols[] = 'external_url';
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
            $table->string('stored_path')->nullable(false)->change();
        });
    }
};
