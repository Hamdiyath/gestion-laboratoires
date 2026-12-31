<?php

namespace App\Enums;

enum IncidentType: string
{
    case Breakdown = 'breakdown';
    case Loss = 'loss';
    case Incident = 'incident';

    public function label(): string
    {
        return match ($this) {
            self::Breakdown => 'Panne',
            self::Loss => 'Perte ou vol',
            self::Incident => 'Incident',
        };
    }

    /**
     * BF-INC-07: the state the equipment takes until the incident is resolved.
     * A plain incident leaves it untouched, but still blocks planning (BF-INC-08).
     */
    public function equipmentStatus(): ?EquipmentStatus
    {
        return match ($this) {
            self::Breakdown => EquipmentStatus::Broken,
            self::Loss => EquipmentStatus::Lost,
            self::Incident => null,
        };
    }
}
