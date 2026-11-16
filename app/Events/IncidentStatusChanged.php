<?php

namespace App\Events;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Listened to by the action log (M2-4, member 1): it carries the old and new values.
 */
class IncidentStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Incident $incident,
        public User $user,
        public IncidentStatus $from,
        public IncidentStatus $to,
    ) {}
}
