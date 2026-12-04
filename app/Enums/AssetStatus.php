<?php

namespace App\Enums;

enum AssetStatus: string
{
    case Active = 'active';
    case Archived = 'archived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.asset_status.{$this->value}";
    }
}
