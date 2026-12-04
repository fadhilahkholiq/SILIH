<?php

namespace App\Enums;

enum LoanStatus: string
{
    case Active = 'active';
    case PartiallyReturned = 'partially_returned';
    case Returned = 'returned';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.loan_status.{$this->value}";
    }
}
