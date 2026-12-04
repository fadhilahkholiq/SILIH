<?php

namespace App\Actions\Loans;

use App\Actions\Maintenance\ReportIncident;
use App\Actions\Reservations\NotifyNextWaitlistEntry;
use App\Enums\IncidentSeverity;
use App\Enums\InspectionPhase;
use App\Enums\LoanItemStatus;
use App\Enums\LoanStatus;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Models\AssetUnit;
use App\Models\InspectionPhoto;
use App\Models\Loan;
use App\Models\LoanInspection;
use App\Models\LoanItem;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\FeatureToggleService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckinLoanItems
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly NotifyNextWaitlistEntry $waitlistNotifier,
        private readonly ReportIncident $reportIncident,
        private readonly FeatureToggleService $featureToggles,
    ) {}

    /**
     * @param  array<int, array{
     *     loan_item_id: int,
     *     quantity_returned: int,
     *     condition_in: string,
     *     checklist_results?: ?array<int, array<string, mixed>>,
     *     notes?: ?string
     * }>  $items
     * @param  array<int, array<int, UploadedFile>>  $itemPhotos
     */
    public function execute(Loan $loan, array $items, User $operator, array $itemPhotos = []): Loan
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => [__('loans.checkin_items_required')],
            ]);
        }

        return DB::transaction(function () use ($loan, $items, $operator, $itemPhotos): Loan {
            $lockedLoan = Loan::query()->whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedLoan->status, [LoanStatus::Returned, LoanStatus::Cancelled], true)) {
                throw ValidationException::withMessages([
                    'loan' => [__('loans.loan_already_closed')],
                ]);
            }

            $itemIds = collect($items)->pluck('loan_item_id')->map(fn ($id) => (int) $id)->unique()->sort()->values();

            $lockedItems = LoanItem::query()
                ->where('loan_id', $lockedLoan->id)
                ->whereIn('id', $itemIds->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $assetIds = $lockedItems->pluck('asset_id')->unique()->sort()->values();
            $lockedAssets = $assetIds->isNotEmpty()
                ? $this->availability->lockAssetsWithParentKits($assetIds->all())
                : collect();

            $unitIds = $lockedItems->pluck('asset_unit_id')->filter()->unique()->sort()->values();
            $lockedUnits = $unitIds->isEmpty()
                ? collect()
                : AssetUnit::query()->whereIn('id', $unitIds->all())->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $now = now();
            $affectedAssetIds = [];

            foreach ($items as $idx => $entry) {
                $loanItem = $lockedItems->get((int) $entry['loan_item_id']);
                if ($loanItem === null) {
                    throw ValidationException::withMessages([
                        'items' => [__('loans.loan_item_not_found')],
                    ]);
                }

                if (in_array($loanItem->status, [LoanItemStatus::Returned, LoanItemStatus::Damaged, LoanItemStatus::Lost], true)) {
                    throw ValidationException::withMessages([
                        'items' => [__('loans.loan_item_already_returned')],
                    ]);
                }

                $returnQty = (int) $entry['quantity_returned'];
                $remainingQty = $loanItem->quantity_loaned - $loanItem->quantity_returned;

                if ($returnQty < 1 || $returnQty > $remainingQty) {
                    throw ValidationException::withMessages([
                        'items' => [__('loans.invalid_return_quantity')],
                    ]);
                }

                $conditionIn = UnitCondition::from((string) $entry['condition_in']);
                $newReturnedTotal = $loanItem->quantity_returned + $returnQty;

                $itemStatus = match ($conditionIn) {
                    UnitCondition::Damaged => LoanItemStatus::Damaged,
                    UnitCondition::Lost => LoanItemStatus::Lost,
                    default => $newReturnedTotal >= $loanItem->quantity_loaned
                        ? LoanItemStatus::Returned
                        : LoanItemStatus::PartiallyReturned,
                };

                $loanItem->update([
                    'quantity_returned' => $newReturnedTotal,
                    'status' => $itemStatus->value,
                    'condition_in' => $conditionIn->value,
                    'returned_at' => in_array($itemStatus, [LoanItemStatus::Returned, LoanItemStatus::Damaged, LoanItemStatus::Lost], true)
                        ? $now
                        : null,
                    'notes' => $entry['notes'] ?? $loanItem->notes,
                ]);

                if ($loanItem->asset_unit_id !== null) {
                    $unit = $lockedUnits->get($loanItem->asset_unit_id);
                    if ($unit !== null) {
                        $nextUnitStatus = match ($conditionIn) {
                            UnitCondition::Damaged => UnitStatus::Maintenance,
                            UnitCondition::Lost => UnitStatus::Retired,
                            default => UnitStatus::Available,
                        };

                        $unit->update([
                            'condition' => $conditionIn->value,
                            'status' => $nextUnitStatus->value,
                        ]);
                    }
                } elseif ($conditionIn === UnitCondition::Lost) {
                    $bulkAsset = $lockedAssets->get($loanItem->asset_id);
                    if ($bulkAsset !== null) {
                        $bulkAsset->update([
                            'total_quantity' => max(0, $bulkAsset->total_quantity - $returnQty),
                        ]);
                    }
                }

                $inspection = LoanInspection::query()->create([
                    'loan_item_id' => $loanItem->id,
                    'phase' => InspectionPhase::Checkin->value,
                    'inspector_id' => $operator->id,
                    'checklist_results' => $entry['checklist_results'] ?? null,
                    'condition' => $conditionIn->value,
                    'notes' => $entry['notes'] ?? null,
                    'inspected_at' => $now,
                ]);

                foreach ($itemPhotos[$idx] ?? [] as $photo) {
                    if ($photo instanceof UploadedFile) {
                        $path = $photo->store("inspections/{$lockedLoan->loan_code}", 'local');
                        InspectionPhoto::query()->create([
                            'loan_inspection_id' => $inspection->id,
                            'file_path' => $path,
                            'created_at' => $now,
                        ]);
                    }
                }

                if (in_array($conditionIn, [UnitCondition::Damaged, UnitCondition::Lost], true) && $this->featureToggles->isEnabled('maintenance')) {
                    $this->reportIncident->execute([
                        'loan_item_id' => $loanItem->id,
                        'asset_id' => $loanItem->asset_id,
                        'asset_unit_id' => $loanItem->asset_unit_id,
                        'severity' => $conditionIn === UnitCondition::Lost
                            ? IncidentSeverity::Lost->value
                            : IncidentSeverity::MajorDamage->value,
                        'description' => $entry['notes'] ?? __('maintenance.auto_reported_from_checkin', ['code' => $lockedLoan->loan_code]),
                    ], $operator);
                }

                $affectedAssetIds[] = $loanItem->asset_id;
                if ($loanItem->parent_kit_asset_id !== null) {
                    $affectedAssetIds[] = $loanItem->parent_kit_asset_id;
                }
            }

            $this->availability->syncAssetsAndParentKits($affectedAssetIds);

            foreach (array_values(array_unique($affectedAssetIds)) as $assetId) {
                $this->waitlistNotifier->execute((int) $assetId);
            }

            $allItems = LoanItem::query()->where('loan_id', $lockedLoan->id)->get();
            $allFinalized = $allItems->every(fn (LoanItem $li): bool => in_array($li->status, [
                LoanItemStatus::Returned,
                LoanItemStatus::Damaged,
                LoanItemStatus::Lost,
            ], true));

            if ($allFinalized) {
                $lockedLoan->update([
                    'status' => LoanStatus::Returned->value,
                    'returned_at' => $now,
                ]);
            } elseif ($allItems->contains(fn (LoanItem $li): bool => $li->quantity_returned > 0)) {
                $lockedLoan->update([
                    'status' => LoanStatus::PartiallyReturned->value,
                ]);
            }

            return $lockedLoan->fresh(['borrower', 'operator', 'items.asset', 'items.assetUnit', 'items.inspections.photos', 'deposits']);
        });
    }
}
