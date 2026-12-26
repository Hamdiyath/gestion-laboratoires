<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Classe extends Model
{
    protected $table = 'classes';

    protected $fillable = [
        'filiere_id',
        'name',
        'code',
        'level',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'classe_user')->withPivot('created_at');
    }
}
