<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeetingNote extends Model
{
    protected $fillable = [
        'user_id',
        'meeting_id',
        'number',
        'title',
        'meeting_date',
        'start_time',
        'end_time',
        'location',
        'chairperson',
        'notulis_name',
        'notulis_nip',
        'participants',
        'agenda',
        'raw_transcript',
        'discussion',
        'decisions',
        'follow_ups',
        'status',
        'is_shared',
        'audio_path',
    ];

    protected $casts = [
        'meeting_date' => 'date',
        'participants' => 'array',
        'follow_ups' => 'array',
        'is_shared' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function canView(User $user): bool
    {
        return $this->user_id === $user->id
            || $this->is_shared
            || $user->isPimpinanOrAdmin();
    }

    public function canManage(User $user): bool
    {
        return $this->user_id === $user->id
            || $user->isPimpinanOrAdmin();
    }
}
