<?php

namespace App\Actions\Reservations;

use App\Actions\Loans\CheckoutLoan;
use App\Enums\ReservationStatus;
use App\Enums\UnitCondition;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConvertToLoan
{
    public function __construct(
        private readonly CheckoutLoan $checkoutLoan,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<int, UploadedFile>>  $itemPhotos
     */
    public function execute(Reservation $reservation, array $data, User $operator, array $itemPhotos = []): Loan
    {
        return DB::transaction(function () use ($reservation, $data, $operator, $itemPhotos): Loan {
            $locked = Reservation::query()
                ->with('items')
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== ReservationStatus::Approved) {
                throw ValidationException::withMessages([
                    'reservation' => [__('reservations.only_approved_can_convert')],
                ]);
            }

            if ($locked->loan()->exists()) {
                throw ValidationException::withMessages([
                    'reservation' => [__('reservations.already_converted')],
                ]);
            }

            $items = ! empty($data['items'])
                ? $data['items']
                : $locked->items->map(fn ($item): array => [
                    'asset_id' => $item->asset_id,
                    'asset_unit_id' => $item->asset_unit_id,
                    'quantity' => $item->quantity,
                    'condition_out' => UnitCondition::Good->value,
                ])->all();

            $checkoutPayload = [
                'borrower_id' => $locked->borrower_id,
                'reservation_id' => $locked->id,
                'due_at' => $data['due_at'] ?? $locked->end_at->toDateTimeString(),
                'purpose' => $data['purpose'] ?? $locked->purpose,
                'notes' => $data['notes'] ?? null,
                'borrower_signature' => $data['borrower_signature'] ?? null,
                'operator_signature' => $data['operator_signature'] ?? null,
                'deposit' => $data['deposit'] ?? null,
                'items' => $items,
            ];

            $loan = $this->checkoutLoan->execute($checkoutPayload, $operator, $itemPhotos);

            $locked->update([
                'status' => ReservationStatus::Converted->value,
            ]);

            return $loan;
        });
    }
}
