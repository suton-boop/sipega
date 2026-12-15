<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyAgendaAttachment extends Model
{
    protected $fillable = [
        'daily_agenda_item_id',
        'user_id',
        'original_name',
        'stored_path',
        'extension',
        'mime_type',
        'size_bytes',
        'merge_into_pdf',
        'merge_status',
        'merge_note',
    ];

    protected $casts = [
        'merge_into_pdf' => 'boolean',
        'size_bytes' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(DailyAgendaItem::class, 'daily_agenda_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getHumanSizeAttribute(): string
    {
        $bytes = (int) $this->size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }
}
