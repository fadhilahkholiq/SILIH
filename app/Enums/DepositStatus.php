<?php

namespace App\Enums;

enum DepositStatus: string
{
    case Held = 'held';
    case Returned = 'returned';
    case Forfeited = 'forfeited';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.deposit_status.{$this->value}";
    }
}
