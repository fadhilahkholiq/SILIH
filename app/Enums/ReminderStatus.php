<?php

namespace App\Enums;

enum ReminderStatus: string
{
    case Sent = 'sent';
    case Failed = 'failed';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.reminder_status.{$this->value}";
    }
}
