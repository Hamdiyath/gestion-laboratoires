<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TpReport extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['submitted_at' => 'datetime'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(TpSession::class, 'tp_session_id');
    }
}
