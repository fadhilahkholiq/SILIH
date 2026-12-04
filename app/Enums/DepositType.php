<?php

namespace App\Enums;

enum DepositType: string
{
    case Cash = 'cash';
    case IdentityCard = 'identity_card';
    case Other = 'other';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.deposit_type.{$this->value}";
    }
}
