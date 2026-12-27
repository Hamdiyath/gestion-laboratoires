<?php

namespace App\Events;

use App\Models\Incident;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Listened to by the action log (M2-4, member 1).
 */
class IncidentReported implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Incident $incident,
        public User $reporter,
    ) {}
}
