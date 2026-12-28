<?php

namespace App\Models;

use App\Enums\TpStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TpSession extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'status' => TpStatus::class,
        'validated_at' => 'datetime',
    ];

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function report(): HasOne
    {
        return $this->hasOne(TpReport::class);
    }
}
