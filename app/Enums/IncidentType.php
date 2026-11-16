<?php

namespace App\Enums;

enum IncidentType: string
{
    case Breakdown = 'breakdown';
    case Theft = 'theft';

    public function label(): string
    {
        return match ($this) {
            self::Breakdown => 'Panne',
            self::Theft => 'Vol',
        };
    }

    /**
     * The state the equipment takes while the incident is being handled.
     */
    public function equipmentStatus(): EquipmentStatus
    {
        return match ($this) {
            self::Breakdown => EquipmentStatus::Broken,
            self::Theft => EquipmentStatus::Stolen,
        };
    }
}
