<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meeting_participants', function (Blueprint $table) {
            if (!Schema::hasColumn('meeting_participants', 'proposed_status')) {
                $table->string('proposed_status', 32)->nullable()->after('status');
            }
            if (!Schema::hasColumn('meeting_participants', 'approval_status')) {
                $table->string('approval_status', 24)->default('none')->after('proposed_status');
            }
            if (!Schema::hasColumn('meeting_participants', 'submitted_by')) {
                $table->unsignedBigInteger('submitted_by')->nullable()->after('discipline_score');
            }
            if (!Schema::hasColumn('meeting_participants', 'submitted_at')) {
                $table->timestamp('submitted_at')->nullable()->after('submitted_by');
            }
            if (!Schema::hasColumn('meeting_participants', 'approved_by')) {
                $table->unsignedBigInteger('approved_by')->nullable()->after('submitted_at');
            }
            if (!Schema::hasColumn('meeting_participants', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('meeting_participants', 'approval_note')) {
                $table->string('approval_note', 255)->nullable()->after('approved_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('meeting_participants', function (Blueprint $table) {
            $cols = [
                'proposed_status',
                'approval_status',
                'submitted_by',
                'submitted_at',
                'approved_by',
                'approved_at',
                'approval_note',
            ];
            $existing = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('meeting_participants', $c)));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
