<?php

namespace App\Enums;

enum IncidentResolution: string
{
    case Open = 'open';
    case Repaired = 'repaired';
    case Replaced = 'replaced';
    case WrittenOff = 'written_off';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.incident_resolution.{$this->value}";
    }
}
