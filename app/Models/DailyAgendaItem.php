<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyAgendaItem extends Model
{
    protected $fillable = [
        'daily_agenda_id',
        'plan_description',
        'status',
        'realization_notes',
        'proof_file_path',
        'proof_text',
        'workflow_phase',
        'evaluation_notes',
        'improvement_plan',
        'start_time',
        'end_time',
        'rhk_text',
        'drive_link',
        'drive_file_id',
    ];

    public function dailyAgenda(): BelongsTo
    {
        return $this->belongsTo(DailyAgenda::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(DailyAgendaAttachment::class, 'daily_agenda_item_id')->orderBy('id');
    }
}
