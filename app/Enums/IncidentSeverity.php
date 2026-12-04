<?php

namespace App\Enums;

enum IncidentSeverity: string
{
    case MinorDamage = 'minor_damage';
    case MajorDamage = 'major_damage';
    case Lost = 'lost';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.incident_severity.{$this->value}";
    }
}
