<?php

namespace Database\Seeders;

use App\Enums\SettingGroup;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // Features (canonical keys per database.md)
            ['group' => SettingGroup::Features, 'key' => 'features.public_catalog', 'value' => true],
            ['group' => SettingGroup::Features, 'key' => 'features.reservations', 'value' => true],
            ['group' => SettingGroup::Features, 'key' => 'features.waitlist', 'value' => true],
            ['group' => SettingGroup::Features, 'key' => 'features.bast_pdf', 'value' => true],
            ['group' => SettingGroup::Features, 'key' => 'features.deposits', 'value' => false],
            ['group' => SettingGroup::Features, 'key' => 'features.maintenance', 'value' => true],
            ['group' => SettingGroup::Features, 'key' => 'features.policies', 'value' => true],
            ['group' => SettingGroup::Features, 'key' => 'features.webhooks', 'value' => false],

            // Organization
            ['group' => SettingGroup::Organization, 'key' => 'org.name', 'value' => config('app.name', 'SILIH')],
            ['group' => SettingGroup::Organization, 'key' => 'org.short_name', 'value' => 'SILIH'],
            ['group' => SettingGroup::Organization, 'key' => 'org.tagline', 'value' => 'Sistem Informasi Layanan Inventaris dan Hak Pakai'],
            ['group' => SettingGroup::Organization, 'key' => 'org.logo_path', 'value' => null],
            ['group' => SettingGroup::Organization, 'key' => 'org.email', 'value' => 'layanan@komunitassilih.org'],
            ['group' => SettingGroup::Organization, 'key' => 'org.phone', 'value' => '+62 812-3456-7890'],
            ['group' => SettingGroup::Organization, 'key' => 'org.address', 'value' => 'Jl. Merdeka Komunitas No. 14, Bandung, Jawa Barat'],
            ['group' => SettingGroup::Organization, 'key' => 'org.timezone', 'value' => config('app.timezone', 'Asia/Jakarta')],
            ['group' => SettingGroup::Organization, 'key' => 'org.locale', 'value' => config('app.locale', 'id')],
            ['group' => SettingGroup::Organization, 'key' => 'org.currency', 'value' => 'IDR'],
            ['group' => SettingGroup::Organization, 'key' => 'org.default_requires_approval', 'value' => false],

            // Notifications
            ['group' => SettingGroup::Notifications, 'key' => 'notifications.email_enabled', 'value' => true],
            ['group' => SettingGroup::Notifications, 'key' => 'notifications.h_minus_1_enabled', 'value' => true],
            ['group' => SettingGroup::Notifications, 'key' => 'notifications.due_today_enabled', 'value' => true],
            ['group' => SettingGroup::Notifications, 'key' => 'notifications.overdue_enabled', 'value' => true],
            ['group' => SettingGroup::Notifications, 'key' => 'notifications.webhook_url', 'value' => null],
            ['group' => SettingGroup::Notifications, 'key' => 'notifications.webhook_secret', 'value' => null],
            ['group' => SettingGroup::Notifications, 'key' => 'notifications.whatsapp_template', 'value' => 'Halo {name}, pengingat peminjaman {loan_code} jatuh tempo pada {due_at}.'],

            // Numbering
            ['group' => SettingGroup::Numbering, 'key' => 'numbering.loan_prefix', 'value' => 'LN'],
            ['group' => SettingGroup::Numbering, 'key' => 'numbering.reservation_prefix', 'value' => 'RSV'],
            ['group' => SettingGroup::Numbering, 'key' => 'numbering.unit_prefix', 'value' => 'AST'],
            ['group' => SettingGroup::Numbering, 'key' => 'numbering.member_prefix', 'value' => 'MBR'],
            ['group' => SettingGroup::Numbering, 'key' => 'numbering.reset_monthly', 'value' => true],
        ];

        foreach ($defaults as $item) {
            Setting::query()->firstOrCreate(
                ['key' => $item['key']],
                [
                    'group' => $item['group']->value,
                    'value' => $item['value'],
                ],
            );
        }
    }
}
