<?php

namespace App\Enums;

enum InspectionPhase: string
{
    case Checkout = 'checkout';
    case Checkin = 'checkin';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.inspection_phase.{$this->value}";
    }
}
