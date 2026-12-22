<?php

namespace App\Enums;

enum RoleName: string
{
    case DepartmentHead = 'department_head';
    case LaboratoryHead = 'laboratory_head';
    case Teacher = 'teacher';
    case ClassHead = 'class_head';
    case TechnicalAdmin = 'technical_admin';

    public function label(): string
    {
        return match ($this) {
            self::DepartmentHead => 'Chef de département',
            self::LaboratoryHead => 'Chef de laboratoire',
            self::Teacher => 'Professeur',
            self::ClassHead => 'Responsable de filière ou de classe',
            self::TechnicalAdmin => 'Administrateur technique',
        };
    }
}
