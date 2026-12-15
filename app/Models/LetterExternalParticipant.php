<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterExternalParticipant extends Model
{
    protected $fillable = [
        'letter_id',
        'external_partner_id',
        'sort_order',
        'name',
        'nip',
        'golongan',
        'position',
        'institution',
        'custom_role',
        'keterangan',
        'city_destination',
        'venue',
        'execution_dates',
        'execution_dates_list',
        'person_in_charge',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'execution_dates_list' => 'array',
    ];

    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(ExternalPartner::class, 'external_partner_id');
    }
}
