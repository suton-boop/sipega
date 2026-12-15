<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalPartner extends Model
{
    protected $fillable = [
        'name',
        'nip',
        'golongan',
        'position',
        'institution',
    ];
}
