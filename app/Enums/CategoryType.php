<?php

namespace App\Enums;

enum CategoryType: string
{
    case Equipment = 'equipment';
    case Consumable = 'consumable';

    public function label(): string
    {
        return match ($this) {
            self::Equipment => 'Matériel',
            self::Consumable => 'Consommable',
        };
    }
}
