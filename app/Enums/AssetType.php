<?php

namespace App\Enums;

enum AssetType: string
{
    case Serialized = 'serialized';
    case Bulk = 'bulk';
    case Kit = 'kit';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.asset_type.{$this->value}";
    }
}
