<?php

namespace App\Enums;

enum EquipmentStatus: string
{
    case InService = 'in_service';
    case Broken = 'broken';
    case Lost = 'lost';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::InService => 'En service',
            self::Broken => 'En panne',
            self::Lost => 'Perdu ou volé',
            self::Retired => 'Réformé',
        };
    }

    /**
     * The states an equipment can end up in once its incident is resolved.
     *
     * @return list<self>
     */
    public static function resolutionOutcomes(): array
    {
        return [self::InService, self::Retired];
    }
}
