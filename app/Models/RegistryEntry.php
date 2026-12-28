<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une ligne de la liste officielle des professeurs. */
class RegistryEntry extends Model
{
    protected $fillable = [
        'email', 'name', 'first_name', 'phone', 'department_id',
        'filiere_ids', 'classe_ids', 'imported_by',
    ];

    protected $hidden = ['otp_hash'];

    /** Conversions de types des colonnes. */
    protected function casts(): array
    {
        return [
            'filiere_ids' => 'array',
            'classe_ids' => 'array',
            'otp_sent_at' => 'datetime',
            'otp_attempts' => 'integer',
        ];
    }
}
