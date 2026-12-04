<?php

namespace App\Enums;

enum MaintenanceType: string
{
    case Corrective = 'corrective';
    case Preventive = 'preventive';
    case Inspection = 'inspection';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.maintenance_type.{$this->value}";
    }
}
