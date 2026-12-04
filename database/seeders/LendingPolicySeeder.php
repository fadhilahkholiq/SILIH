<?php

namespace Database\Seeders;

use App\Models\LendingPolicy;
use Illuminate\Database\Seeder;

class LendingPolicySeeder extends Seeder
{
    public function run(): void
    {
        if (LendingPolicy::query()->whereNull('category_id')->exists()) {
            return;
        }

        LendingPolicy::query()->create([
            'category_id' => null,
            'max_active_items' => 5,
            'max_loan_days' => 7,
            'max_renewals' => 1,
            'grace_period_days' => 1,
            'auto_suspend_overdue_days' => null,
            'require_bast' => false,
            'require_deposit' => false,
        ]);
    }
}
