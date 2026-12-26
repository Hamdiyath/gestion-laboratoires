<?php

namespace App\Enums;

enum TpStatus: string
{
    case Planned = 'planned';
    case Approved = 'approved';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Programmée',
            self::Approved => 'Validée',
            self::Completed => 'Réalisée',
            self::Cancelled => 'Annulée',
        };
    }
}
