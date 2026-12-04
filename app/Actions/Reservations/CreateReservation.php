<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Asset;
use App\Models\Borrower;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\Setting;
use App\Services\AvailabilityService;
use App\Services\PolicyEngineService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateReservation
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly PolicyEngineService $policyEngine,
    ) {}

    /**
     * @param  array{
     *     borrower_id: int,
     *     start_at: string,
     *     end_at: string,
     *     purpose?: ?string,
     *     items: array<int, array{asset_id: int, asset_unit_id?: ?int, quantity?: int}>
     * }  $data
     */
    public function execute(array $data): Reservation
    {
        return DB::transaction(function () use ($data): Reservation {
            $borrower = Borrower::query()->whereKey($data['borrower_id'])->lockForUpdate()->firstOrFail();

            if ($borrower->is_suspended && ($borrower->suspended_until === null || $borrower->suspended_until->isFuture())) {
                throw ValidationException::withMessages([
                    'borrower_id' => [__('loans.borrower_suspended')],
                ]);
            }

            $startAt = CarbonImmutable::parse((string) $data['start_at']);
            $endAt = CarbonImmutable::parse((string) $data['end_at']);

            if ($endAt->lessThanOrEqualTo($startAt)) {
                throw ValidationException::withMessages([
                    'end_at' => [__('reservations.end_at_after_start')],
                ]);
            }

            $rawItems = $data['items'];
            $this->policyEngine->validateReservation($borrower, $rawItems, $startAt, $endAt);

            $expandedLines = $this->availability->lockAndVerifyCheckout(
                $rawItems,
                $startAt,
                $endAt,
                excludeReservationId: null,
                forAdvanceBooking: true,
            );

            $requiresApproval = $this->resolveApprovalCascade(
                collect($rawItems)->pluck('asset_id')->map(fn ($id) => (int) $id)->unique()->values()->all(),
            );

            $status = $requiresApproval
                ? ReservationStatus::Pending
                : ReservationStatus::Approved;

            $reservation = Reservation::query()->create([
                'reservation_code' => $this->generateCode(),
                'borrower_id' => $borrower->id,
                'status' => $status->value,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'purpose' => $data['purpose'] ?? null,
            ]);

            foreach ($expandedLines as $line) {
                ReservationItem::query()->create([
                    'reservation_id' => $reservation->id,
                    'asset_id' => $line['asset_id'],
                    'asset_unit_id' => $line['asset_unit_id'],
                    'quantity' => $line['quantity'],
                ]);
            }

            return $reservation->fresh(['borrower', 'items.asset', 'items.assetUnit']);
        });
    }

    /**
     * Cascade: asset.requires_approval ?? category.requires_approval ?? global_default.
     *
     * @param  list<int>  $assetIds
     */
    private function resolveApprovalCascade(array $assetIds): bool
    {
        $globalDefault = (bool) (Setting::query()->where('key', 'org.default_requires_approval')->value('value') ?? false);
        $assets = Asset::query()->with('category')->whereIn('id', $assetIds)->get();

        foreach ($assets as $asset) {
            $requires = $asset->requires_approval
                ?? $asset->category?->requires_approval
                ?? $globalDefault;

            if ($requires) {
                return true;
            }
        }

        return false;
    }

    private function generateCode(): string
    {
        $prefix = (string) (Setting::query()->where('key', 'numbering.reservation_prefix')->value('value') ?? 'RSV');
        $ym = now()->format('Ym');
        $base = strtoupper($prefix).'-'.$ym;
        $seq = Reservation::query()->where('reservation_code', 'like', "{$base}-%")->count() + 1;

        do {
            $code = sprintf('%s-%04d', $base, $seq);
            $seq++;
        } while (Reservation::query()->where('reservation_code', $code)->exists());

        return $code;
    }
}
