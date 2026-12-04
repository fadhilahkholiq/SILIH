<?php

namespace App\Actions\Loans;

use App\Enums\DepositStatus;
use App\Models\Deposit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageDeposit
{
    public function execute(Deposit $deposit, DepositStatus $status, User $actor, ?string $notes = null): Deposit
    {
        if (! in_array($status, [DepositStatus::Returned, DepositStatus::Forfeited], true)) {
            throw ValidationException::withMessages([
                'status' => [__('loans.invalid_deposit_transition')],
            ]);
        }

        return DB::transaction(function () use ($deposit, $status, $actor, $notes): Deposit {
            $locked = Deposit::query()->whereKey($deposit->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== DepositStatus::Held) {
                throw ValidationException::withMessages([
                    'status' => [__('loans.deposit_already_settled')],
                ]);
            }

            $locked->update([
                'status' => $status->value,
                'released_by' => $actor->id,
                'released_at' => now(),
                'notes' => $notes ?? $locked->notes,
            ]);

            return $locked->fresh();
        });
    }
}
