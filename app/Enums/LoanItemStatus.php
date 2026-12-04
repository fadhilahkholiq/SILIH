<?php

namespace App\Enums;

enum LoanItemStatus: string
{
    case Loaned = 'loaned';
    case PartiallyReturned = 'partially_returned';
    case Returned = 'returned';
    case Damaged = 'damaged';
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
        return "enums.loan_item_status.{$this->value}";
    }
}
