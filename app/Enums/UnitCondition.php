<?php

namespace App\Enums;

enum UnitCondition: string
{
    case Good = 'good';
    case Fair = 'fair';
    case NeedsRepair = 'needs_repair';
    case Damaged = 'damaged';
    case Lost = 'lost';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<string>
     */
    public static function checkoutValues(): array
    {
        return [
            self::Good->value,
            self::Fair->value,
            self::NeedsRepair->value,
        ];
    }

    public function labelKey(): string
    {
        return "enums.unit_condition.{$this->value}";
    }
}
