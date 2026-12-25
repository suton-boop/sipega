<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyAgendaAttachment extends Model
{
    protected $fillable = [
        'daily_agenda_item_id',
        'user_id',
        'attachment_type',
        'original_name',
        'stored_path',
        'external_url',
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

    public function isLink(): bool
    {
        return $this->attachment_type === 'link'
            || $this->extension === 'link'
            || !empty($this->external_url);
    }

    public function getSafeExternalUrlAttribute(): ?string
    {
        $url = trim((string) $this->external_url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $url : null;
    }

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
        if ($this->isLink()) {
            return 'Tautan';
        }
        $bytes = (int) $this->size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }
}
