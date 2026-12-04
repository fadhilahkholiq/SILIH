<?php

namespace App\Enums;

enum UnitStatus: string
{
    case Available = 'available';
    case Loaned = 'loaned';
    case Reserved = 'reserved';
    case Maintenance = 'maintenance';
    case Retired = 'retired';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.unit_status.{$this->value}";
    }
}
