<?php

namespace App\Enums;

enum SettingGroup: string
{
    case Organization = 'organization';
    case Features = 'features';
    case Notifications = 'notifications';
    case Numbering = 'numbering';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function labelKey(): string
    {
        return "enums.setting_group.{$this->value}";
    }
}
