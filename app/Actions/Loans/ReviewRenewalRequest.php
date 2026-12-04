<?php

namespace App\Actions\Loans;

use App\Enums\RenewalRequestStatus;
use App\Models\RenewalRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewRenewalRequest
{
    public function __construct(
        private readonly RenewLoan $renewLoan,
    ) {}

    public function execute(
        RenewalRequest $renewalRequest,
        RenewalRequestStatus $decision,
        User $reviewer,
        ?string $reviewNotes = null,
    ): RenewalRequest {
        if (! in_array($decision, [RenewalRequestStatus::Approved, RenewalRequestStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'status' => [__('reservations.invalid_renewal_decision')],
            ]);
        }

        return DB::transaction(function () use ($renewalRequest, $decision, $reviewer, $reviewNotes): RenewalRequest {
            $locked = RenewalRequest::query()->with('loan')->whereKey($renewalRequest->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== RenewalRequestStatus::Pending) {
                throw ValidationException::withMessages([
                    'renewal' => [__('reservations.only_pending_can_review')],
                ]);
            }

            if ($decision === RenewalRequestStatus::Approved) {
                $this->renewLoan->execute(
                    $locked->loan,
                    CarbonImmutable::instance($locked->requested_due_at),
                    $reviewNotes,
                );
            }

            $locked->update([
                'status' => $decision->value,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes,
            ]);

            return $locked->fresh(['loan', 'requester', 'reviewer']);
        });
    }
}
