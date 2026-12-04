<?php

namespace App\Actions\Loans;

use App\Enums\LoanItemStatus;
use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Services\PolicyEngineService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RenewLoan
{
    public function __construct(
        private readonly PolicyEngineService $policyEngine,
    ) {}

    public function execute(
        Loan $loan,
        CarbonImmutable $newDueAt,
        ?string $notes = null,
        ?User $actor = null,
        bool $override = false,
    ): Loan {
        return DB::transaction(function () use ($loan, $newDueAt, $notes, $actor, $override): Loan {
            $lockedLoan = Loan::query()->whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedLoan->status, [LoanStatus::Active, LoanStatus::PartiallyReturned, LoanStatus::Overdue], true)) {
                throw ValidationException::withMessages([
                    'loan' => [__('loans.loan_cannot_renew')],
                ]);
            }

            if ($newDueAt->lessThanOrEqualTo($lockedLoan->due_at)) {
                throw ValidationException::withMessages([
                    'due_at' => [__('loans.new_due_must_extend')],
                ]);
            }

            $this->policyEngine->validateRenewal($lockedLoan, $newDueAt, $actor, $override);

            $nextStatus = $lockedLoan->status === LoanStatus::Overdue && $newDueAt->isFuture()
                ? LoanStatus::Active->value
                : $lockedLoan->status->value;

            $lockedLoan->update([
                'due_at' => $newDueAt,
                'status' => $nextStatus,
                'renewal_count' => $lockedLoan->renewal_count + 1,
                'notes' => $notes ?? $lockedLoan->notes,
            ]);

            LoanItem::query()
                ->where('loan_id', $lockedLoan->id)
                ->whereIn('status', [LoanItemStatus::Loaned->value, LoanItemStatus::PartiallyReturned->value])
                ->update(['due_at' => $newDueAt]);

            return $lockedLoan->fresh();
        });
    }
}
