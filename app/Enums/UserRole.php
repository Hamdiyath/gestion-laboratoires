<?php

namespace App\Enums;

enum UserRole: string
{
    case LabTechnician = 'lab_technician';
    case DepartmentHead = 'department_head';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::LabTechnician => 'Laborantin',
            self::DepartmentHead => 'Chef de département',
            self::Admin => 'Administrateur',
        };
    }
}
