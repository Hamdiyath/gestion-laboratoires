<?php

namespace App\Enums;

/**
 * RG-INC-06: two states only. Intermediate steps are actions in the history.
 */
enum IncidentStatus: string
{
    case Unresolved = 'unresolved';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Unresolved => 'Non résolu',
            self::Resolved => 'Résolu',
        };
    }
}
