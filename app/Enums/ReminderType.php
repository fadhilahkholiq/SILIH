<?php

namespace App\Enums;

enum ReminderType: string
{
    case HMinus1 = 'h_minus_1';
    case DueToday = 'due_today';
    case Overdue = 'overdue';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.reminder_type.{$this->value}";
    }
}
