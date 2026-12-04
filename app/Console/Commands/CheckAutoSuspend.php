<?php

namespace App\Console\Commands;

use App\Enums\LoanStatus;
use App\Models\Borrower;
use App\Services\PolicyEngineService;
use Illuminate\Console\Command;

class CheckAutoSuspend extends Command
{
    protected $signature = 'silih:check-auto-suspend';

    protected $description = 'Automatically suspend borrowers with overdue loans exceeding policy threshold.';

    public function handle(PolicyEngineService $policyEngine): int
    {
        $globalPolicy = $policyEngine->resolvePolicy(null);
        $thresholdDays = $globalPolicy->auto_suspend_overdue_days;

        if ($thresholdDays === null) {
            return self::SUCCESS;
        }

        $cutoff = now()->subDays((int) $thresholdDays);

        $borrowers = Borrower::query()
            ->where('is_suspended', false)
            ->whereHas('loans', function ($query) use ($cutoff): void {
                $query->whereIn('status', [
                    LoanStatus::Active->value,
                    LoanStatus::PartiallyReturned->value,
                    LoanStatus::Overdue->value,
                ])->where('due_at', '<=', $cutoff);
            })
            ->get();

        foreach ($borrowers as $borrower) {
            $borrower->update([
                'is_suspended' => true,
                'suspension_reason' => __('policies.auto_suspended_overdue', ['days' => $thresholdDays]),
            ]);
        }

        $this->info("Auto-suspended {$borrowers->count()} borrowers.");

        return self::SUCCESS;
    }
}
