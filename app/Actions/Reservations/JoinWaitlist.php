<?php

namespace App\Actions\Reservations;

use App\Enums\WaitlistStatus;
use App\Models\Waitlist;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JoinWaitlist
{
    /**
     * @param  array{asset_id: int, borrower_id: int, desired_start_at?: ?string}  $data
     */
    public function execute(array $data): Waitlist
    {
        return DB::transaction(function () use ($data): Waitlist {
            $alreadyWaiting = Waitlist::query()
                ->where('asset_id', $data['asset_id'])
                ->where('borrower_id', $data['borrower_id'])
                ->where('status', WaitlistStatus::Waiting->value)
                ->exists();

            if ($alreadyWaiting) {
                throw ValidationException::withMessages([
                    'asset_id' => [__('reservations.already_on_waitlist')],
                ]);
            }

            return Waitlist::query()->create([
                'asset_id' => $data['asset_id'],
                'borrower_id' => $data['borrower_id'],
                'desired_start_at' => $data['desired_start_at'] ?? null,
                'status' => WaitlistStatus::Waiting->value,
            ]);
        });
    }
}
