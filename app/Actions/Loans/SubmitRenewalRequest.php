<?php

namespace App\Actions\Loans;

use App\Enums\LoanStatus;
use App\Enums\RenewalRequestStatus;
use App\Models\Loan;
use App\Models\RenewalRequest;
use App\Models\User;
use App\Services\PolicyEngineService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitRenewalRequest
{
    public function __construct(
        private readonly PolicyEngineService $policyEngine,
    ) {}

    /**
     * @param  array{requested_due_at: string, reason?: ?string}  $data
     */
    public function execute(Loan $loan, array $data, User $requester): RenewalRequest
    {
        return DB::transaction(function () use ($loan, $data, $requester): RenewalRequest {
            $lockedLoan = Loan::query()->whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedLoan->status, [LoanStatus::Active, LoanStatus::PartiallyReturned, LoanStatus::Overdue], true)) {
                throw ValidationException::withMessages([
                    'loan' => [__('loans.loan_cannot_renew')],
                ]);
            }

            $requestedDue = CarbonImmutable::parse((string) $data['requested_due_at']);
            if ($requestedDue->lessThanOrEqualTo($lockedLoan->due_at)) {
                throw ValidationException::withMessages([
                    'requested_due_at' => [__('loans.new_due_must_extend')],
                ]);
            }

            $this->policyEngine->validateRenewal($lockedLoan, $requestedDue, $requester);

            $hasPending = RenewalRequest::query()
                ->where('loan_id', $lockedLoan->id)
                ->where('status', RenewalRequestStatus::Pending->value)
                ->exists();

            if ($hasPending) {
                throw ValidationException::withMessages([
                    'loan' => [__('reservations.renewal_already_pending')],
                ]);
            }

            return RenewalRequest::query()->create([
                'loan_id' => $lockedLoan->id,
                'requested_by' => $requester->id,
                'requested_due_at' => $requestedDue,
                'reason' => $data['reason'] ?? null,
                'status' => RenewalRequestStatus::Pending->value,
            ]);
        });
    }
}
