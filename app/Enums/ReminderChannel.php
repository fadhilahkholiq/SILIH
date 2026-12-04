<?php

namespace App\Enums;

enum ReminderChannel: string
{
    case Email = 'email';
    case Webhook = 'webhook';
    case WhatsappManual = 'whatsapp_manual';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.reminder_channel.{$this->value}";
    }
}
