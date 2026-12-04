<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Enums\LoanItemStatus;
use App\Enums\LoanStatus;
use App\Enums\MaintenanceStatus;
use App\Enums\ReservationStatus;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Models\Asset;
use App\Models\AssetKitItem;
use App\Models\AssetUnit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AvailabilityService
{
    /**
     * Expand requested cart items (serialized, bulk, kit) into concrete allocatable lines,
     * lock involved Asset and AssetUnit rows in ascending ID order, and verify overlap availability.
     *
     * Must be called inside DB::transaction().
     *
     * @param  array<int, array{asset_id: int, asset_unit_id?: ?int, quantity?: int}>  $requestedItems
     * @return list<array{asset_id: int, asset_unit_id: ?int, parent_kit_asset_id: ?int, quantity: int}>
     *
     * @throws ValidationException
     */
    public function lockAndVerifyCheckout(
        array $requestedItems,
        CarbonInterface $reqStart,
        CarbonInterface $reqEnd,
        ?int $excludeReservationId = null,
        bool $forAdvanceBooking = false,
    ): array {
        if ($requestedItems === []) {
            throw ValidationException::withMessages([
                'items' => [__('loans.items_required')],
            ]);
        }

        // 1. Pre-fetch root requested asset types & kit definitions to determine all involved IDs.
        $rootAssetIds = collect($requestedItems)->pluck('asset_id')->map(fn ($id) => (int) $id)->unique()->values();
        $rootAssets = Asset::query()->whereIn('id', $rootAssetIds)->get()->keyBy('id');

        $kitIds = $rootAssets->filter(fn (Asset $a) => $a->asset_type === AssetType::Kit)->keys()->values();
        $kitItemsByKitId = $kitIds->isEmpty()
            ? collect()
            : AssetKitItem::query()->whereIn('kit_asset_id', $kitIds)->get()->groupBy('kit_asset_id');

        $allAssetIds = $rootAssetIds->merge(
            $kitItemsByKitId->flatten(1)->pluck('component_asset_id')->map(fn ($id) => (int) $id),
        )->unique()->sort()->values();

        // 2. Deterministic ascending lock order on assets.
        /** @var Collection<int, Asset> $lockedAssets */
        $lockedAssets = Asset::query()
            ->whereIn('id', $allAssetIds->all())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($allAssetIds as $assetId) {
            $asset = $lockedAssets->get($assetId);
            if ($asset === null || $asset->status !== AssetStatus::Active) {
                throw ValidationException::withMessages([
                    'items' => [__('loans.asset_not_available', ['name' => $asset?->name ?? "#{$assetId}"])],
                ]);
            }
        }

        // 3. Collect all explicit unit IDs (from request and pinned kit components) + candidate units for unpinned serialized kit components.
        $explicitUnitIds = collect($requestedItems)
            ->pluck('asset_unit_id')
            ->filter()
            ->map(fn ($id) => (int) $id);

        $pinnedKitUnitIds = $kitItemsByKitId->flatten(1)
            ->pluck('component_unit_id')
            ->filter()
            ->map(fn ($id) => (int) $id);

        $serializedAssetIdsForAutoPick = $rootAssets
            ->filter(fn (Asset $a): bool => $a->asset_type === AssetType::Serialized)
            ->filter(function (Asset $a) use ($requestedItems): bool {
                foreach ($requestedItems as $item) {
                    if ((int) $item['asset_id'] === $a->id && empty($item['asset_unit_id'])) {
                        return true;
                    }
                }

                return false;
            })
            ->keys()
            ->values();

        $serializedComponentAssetIds = $kitItemsByKitId->flatten(1)
            ->filter(function (AssetKitItem $kitItem) use ($lockedAssets): bool {
                $comp = $lockedAssets->get($kitItem->component_asset_id);

                return $comp !== null && $comp->asset_type === AssetType::Serialized && $kitItem->component_unit_id === null;
            })
            ->pluck('component_asset_id')
            ->merge($serializedAssetIdsForAutoPick)
            ->unique()
            ->values();

        $candidateUnitIds = $serializedComponentAssetIds->isEmpty()
            ? collect()
            : AssetUnit::query()
                ->whereIn('asset_id', $serializedComponentAssetIds->all())
                ->pluck('id')
                ->map(fn ($id) => (int) $id);

        $allUnitIds = $explicitUnitIds
            ->merge($pinnedKitUnitIds)
            ->merge($candidateUnitIds)
            ->unique()
            ->sort()
            ->values();

        /** @var Collection<int, AssetUnit> $lockedUnits */
        $lockedUnits = $allUnitIds->isEmpty()
            ? collect()
            : AssetUnit::query()
                ->whereIn('id', $allUnitIds->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

        // 4. Expand kits and check overlaps per unit / bulk pool while tracking in-cart allocations.
        $expandedLines = [];
        $claimedUnitIds = [];
        $claimedBulkQty = [];

        foreach ($requestedItems as $item) {
            $assetId = (int) $item['asset_id'];
            $asset = $lockedAssets->get($assetId);
            $qty = max(1, (int) ($item['quantity'] ?? 1));

            if ($asset === null) {
                throw ValidationException::withMessages(['items' => [__('loans.asset_not_available', ['name' => "#{$assetId}"])]]);
            }

            if ($asset->asset_type === AssetType::Kit) {
                /** @var Collection<int, AssetKitItem> $components */
                $components = $kitItemsByKitId->get($asset->id, collect());
                if ($components->isEmpty()) {
                    throw ValidationException::withMessages(['items' => [__('loans.kit_empty', ['name' => $asset->name])]]);
                }

                for ($k = 0; $k < $qty; $k++) {
                    foreach ($components as $component) {
                        $compAsset = $lockedAssets->get($component->component_asset_id);
                        if ($compAsset === null) {
                            throw ValidationException::withMessages(['items' => [__('loans.asset_not_available', ['name' => $asset->name])]]);
                        }

                        if ($compAsset->asset_type === AssetType::Serialized) {
                            if ($component->component_unit_id !== null) {
                                $unit = $lockedUnits->get($component->component_unit_id);
                                $unitOk = $unit !== null && ! in_array($unit->id, $claimedUnitIds, true)
                                    && ($forAdvanceBooking
                                        ? $this->isUnitAvailableForWindow($unit, $reqStart, $reqEnd, $excludeReservationId)
                                        : $this->isUnitAvailable($unit, $reqStart, $reqEnd, $excludeReservationId));
                                if (! $unitOk) {
                                    throw ValidationException::withMessages([
                                        'items' => [__('loans.kit_component_unavailable', ['kit' => $asset->name, 'component' => $compAsset->name])],
                                    ]);
                                }
                                $claimedUnitIds[] = $unit->id;
                                $expandedLines[] = [
                                    'asset_id' => $compAsset->id,
                                    'asset_unit_id' => $unit->id,
                                    'parent_kit_asset_id' => $asset->id,
                                    'quantity' => 1,
                                ];
                            } else {
                                $needed = max(1, $component->quantity);
                                $picked = $lockedUnits
                                    ->where('asset_id', $compAsset->id)
                                    ->filter(fn (AssetUnit $u): bool => ! in_array($u->id, $claimedUnitIds, true)
                                        && ($forAdvanceBooking
                                            ? $this->isUnitAvailableForWindow($u, $reqStart, $reqEnd, $excludeReservationId)
                                            : $this->isUnitAvailable($u, $reqStart, $reqEnd, $excludeReservationId)))
                                    ->take($needed);

                                if ($picked->count() < $needed) {
                                    throw ValidationException::withMessages([
                                        'items' => [__('loans.kit_component_unavailable', ['kit' => $asset->name, 'component' => $compAsset->name])],
                                    ]);
                                }

                                foreach ($picked as $unit) {
                                    $claimedUnitIds[] = $unit->id;
                                    $expandedLines[] = [
                                        'asset_id' => $compAsset->id,
                                        'asset_unit_id' => $unit->id,
                                        'parent_kit_asset_id' => $asset->id,
                                        'quantity' => 1,
                                    ];
                                }
                            }
                        } else {
                            $neededBulk = max(1, $component->quantity);
                            $alreadyClaimed = $claimedBulkQty[$compAsset->id] ?? 0;
                            $remaining = $this->availableBulkQuantity($compAsset, $reqStart, $reqEnd, $excludeReservationId) - $alreadyClaimed;

                            if ($remaining < $neededBulk) {
                                throw ValidationException::withMessages([
                                    'items' => [__('loans.kit_component_unavailable', ['kit' => $asset->name, 'component' => $compAsset->name])],
                                ]);
                            }

                            $claimedBulkQty[$compAsset->id] = $alreadyClaimed + $neededBulk;
                            $expandedLines[] = [
                                'asset_id' => $compAsset->id,
                                'asset_unit_id' => null,
                                'parent_kit_asset_id' => $asset->id,
                                'quantity' => $neededBulk,
                            ];
                        }
                    }
                }

                continue;
            }

            if ($asset->asset_type === AssetType::Serialized) {
                $unitId = ! empty($item['asset_unit_id']) ? (int) $item['asset_unit_id'] : null;

                if ($unitId === null) {
                    $picked = $lockedUnits
                        ->where('asset_id', $asset->id)
                        ->filter(fn (AssetUnit $u): bool => ! in_array($u->id, $claimedUnitIds, true)
                            && ($forAdvanceBooking
                                ? $this->isUnitAvailableForWindow($u, $reqStart, $reqEnd, $excludeReservationId)
                                : $this->isUnitAvailable($u, $reqStart, $reqEnd, $excludeReservationId)))
                        ->take($qty);

                    if ($picked->count() < $qty) {
                        throw ValidationException::withMessages([
                            'items' => [__('loans.insufficient_serialized_units', ['name' => $asset->name, 'available' => $picked->count()])],
                        ]);
                    }

                    foreach ($picked as $unit) {
                        $claimedUnitIds[] = $unit->id;
                        $expandedLines[] = [
                            'asset_id' => $asset->id,
                            'asset_unit_id' => $unit->id,
                            'parent_kit_asset_id' => null,
                            'quantity' => 1,
                        ];
                    }

                    continue;
                }

                $unit = $lockedUnits->get($unitId);
                if ($unit === null || $unit->asset_id !== $asset->id) {
                    throw ValidationException::withMessages([
                        'items' => [__('loans.unit_not_found')],
                    ]);
                }

                if (in_array($unit->id, $claimedUnitIds, true)) {
                    throw ValidationException::withMessages([
                        'items' => [__('loans.duplicate_unit_in_cart', ['code' => $unit->unit_code])],
                    ]);
                }

                $unitAvailable = $forAdvanceBooking
                    ? $this->isUnitAvailableForWindow($unit, $reqStart, $reqEnd, $excludeReservationId)
                    : $this->isUnitAvailable($unit, $reqStart, $reqEnd, $excludeReservationId);

                if (! $unitAvailable) {
                    throw ValidationException::withMessages([
                        'items' => [__('loans.unit_not_available', ['code' => $unit->unit_code])],
                    ]);
                }

                $claimedUnitIds[] = $unit->id;
                $expandedLines[] = [
                    'asset_id' => $asset->id,
                    'asset_unit_id' => $unit->id,
                    'parent_kit_asset_id' => null,
                    'quantity' => 1,
                ];

                continue;
            }

            // Bulk asset
            $alreadyClaimed = $claimedBulkQty[$asset->id] ?? 0;
            $remaining = $this->availableBulkQuantity($asset, $reqStart, $reqEnd, $excludeReservationId) - $alreadyClaimed;

            if ($remaining < $qty) {
                throw ValidationException::withMessages([
                    'items' => [__('loans.insufficient_bulk_stock', ['name' => $asset->name, 'available' => max(0, $remaining)])],
                ]);
            }

            $claimedBulkQty[$asset->id] = $alreadyClaimed + $qty;
            $expandedLines[] = [
                'asset_id' => $asset->id,
                'asset_unit_id' => null,
                'parent_kit_asset_id' => null,
                'quantity' => $qty,
            ];
        }

        return $expandedLines;
    }

    public function isUnitAvailable(
        AssetUnit $unit,
        CarbonInterface $reqStart,
        CarbonInterface $reqEnd,
        ?int $excludeReservationId = null,
    ): bool {
        if (in_array($unit->status, [UnitStatus::Loaned, UnitStatus::Maintenance, UnitStatus::Retired], true)) {
            return false;
        }

        if ($unit->condition === UnitCondition::Lost) {
            return false;
        }

        $hasOverlappingLoan = DB::table('loan_items as li')
            ->join('loans as l', 'l.id', '=', 'li.loan_id')
            ->where('li.asset_unit_id', $unit->id)
            ->whereIn('li.status', [LoanItemStatus::Loaned->value, LoanItemStatus::PartiallyReturned->value])
            ->whereIn('l.status', [LoanStatus::Active->value, LoanStatus::PartiallyReturned->value, LoanStatus::Overdue->value])
            ->where('l.loaned_at', '<', $reqEnd)
            ->where('li.due_at', '>', $reqStart)
            ->exists();

        if ($hasOverlappingLoan) {
            return false;
        }

        $hasOverlappingReservation = DB::table('reservation_items as ri')
            ->join('reservations as r', 'r.id', '=', 'ri.reservation_id')
            ->where('ri.asset_unit_id', $unit->id)
            ->where('r.status', ReservationStatus::Approved->value)
            ->when($excludeReservationId !== null, fn ($q) => $q->where('r.id', '!=', $excludeReservationId))
            ->where('r.start_at', '<', $reqEnd)
            ->where('r.end_at', '>', $reqStart)
            ->exists();

        return ! $hasOverlappingReservation;
    }

    public function availableBulkQuantity(
        Asset $asset,
        CarbonInterface $reqStart,
        CarbonInterface $reqEnd,
        ?int $excludeReservationId = null,
    ): int {
        $loanedQty = (int) DB::table('loan_items as li')
            ->join('loans as l', 'l.id', '=', 'li.loan_id')
            ->where('li.asset_id', $asset->id)
            ->whereIn('li.status', [LoanItemStatus::Loaned->value, LoanItemStatus::PartiallyReturned->value])
            ->whereIn('l.status', [LoanStatus::Active->value, LoanStatus::PartiallyReturned->value, LoanStatus::Overdue->value])
            ->where('l.loaned_at', '<', $reqEnd)
            ->where('li.due_at', '>', $reqStart)
            ->selectRaw('COALESCE(SUM(li.quantity_loaned - li.quantity_returned), 0) AS agg')
            ->value('agg');

        $reservedQty = (int) DB::table('reservation_items as ri')
            ->join('reservations as r', 'r.id', '=', 'ri.reservation_id')
            ->where('ri.asset_id', $asset->id)
            ->where('r.status', ReservationStatus::Approved->value)
            ->when($excludeReservationId !== null, fn ($q) => $q->where('r.id', '!=', $excludeReservationId))
            ->where('r.start_at', '<', $reqEnd)
            ->where('r.end_at', '>', $reqStart)
            ->selectRaw('COALESCE(SUM(ri.quantity), 0) AS agg')
            ->value('agg');

        $maintenanceQty = (int) DB::table('maintenances')
            ->where('asset_id', $asset->id)
            ->whereNull('asset_unit_id')
            ->where('status', MaintenanceStatus::InProgress->value)
            ->selectRaw('COALESCE(SUM(quantity), 0) AS agg')
            ->value('agg');

        return max(0, $asset->total_quantity - ($loanedQty + $reservedQty + $maintenanceQty));
    }

    public function isKitAvailableNow(Asset $kit): bool
    {
        if ($kit->asset_type !== AssetType::Kit || $kit->status !== AssetStatus::Active) {
            return false;
        }

        $kit->loadMissing('kitItems.componentAsset', 'kitItems.componentUnit');

        if ($kit->kitItems->isEmpty()) {
            return false;
        }

        $now = now();
        $end = now()->addDay();

        foreach ($kit->kitItems as $component) {
            $compAsset = $component->componentAsset;
            if ($compAsset === null || $compAsset->status !== AssetStatus::Active) {
                return false;
            }

            if ($compAsset->asset_type === AssetType::Serialized) {
                if ($component->componentUnit !== null) {
                    if (! $this->isUnitAvailable($component->componentUnit, $now, $end)) {
                        return false;
                    }
                } else {
                    $availableCount = AssetUnit::query()
                        ->where('asset_id', $compAsset->id)
                        ->where('status', UnitStatus::Available->value)
                        ->count();

                    if ($availableCount < max(1, $component->quantity)) {
                        return false;
                    }
                }
            } else {
                if ($this->availableBulkQuantity($compAsset, $now, $end) < max(1, $component->quantity)) {
                    return false;
                }
            }
        }

        return true;
    }

    public function syncCachedAvailability(Asset $lockedAsset): void
    {
        if ($lockedAsset->asset_type === AssetType::Serialized) {
            $total = AssetUnit::query()
                ->where('asset_id', $lockedAsset->id)
                ->where('status', '!=', UnitStatus::Retired->value)
                ->count();

            $available = AssetUnit::query()
                ->where('asset_id', $lockedAsset->id)
                ->where('status', UnitStatus::Available->value)
                ->count();

            $lockedAsset->update([
                'total_quantity' => $total,
                'available_quantity' => $available,
            ]);

            return;
        }

        if ($lockedAsset->asset_type === AssetType::Bulk) {
            $available = $this->availableBulkQuantity($lockedAsset, now(), now()->addMinute());
            $lockedAsset->update(['available_quantity' => $available]);

            return;
        }

        if ($lockedAsset->asset_type === AssetType::Kit) {
            $lockedAsset->update([
                'available_quantity' => $this->isKitAvailableNow($lockedAsset) ? 1 : 0,
            ]);
        }
    }

    /**
     * Lock involved assets and any parent kits referencing them in ascending ID order.
     *
     * @param  list<int>  $assetIds
     * @return Collection<int, Asset>
     */
    public function lockAssetsWithParentKits(array $assetIds): Collection
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $assetIds)));
        if ($uniqueIds === []) {
            return collect();
        }

        $kitIds = AssetKitItem::query()
            ->whereIn('component_asset_id', $uniqueIds)
            ->pluck('kit_asset_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $allIds = array_values(array_unique([...$uniqueIds, ...$kitIds]));
        sort($allIds);

        return Asset::query()
            ->whereIn('id', $allIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * Refresh cached availability for a set of assets and any parent kits referencing them.
     *
     * @param  list<int>  $assetIds
     */
    public function syncAssetsAndParentKits(array $assetIds): void
    {
        $assets = $this->lockAssetsWithParentKits($assetIds);
        foreach ($assets as $asset) {
            $this->syncCachedAvailability($asset);
        }
    }

    /**
     * Build day-by-day availability calendar data for a given asset within [startDate, endDate].
     *
     * @return array{
     *     asset_id: int,
     *     asset_type: string,
     *     total_quantity: int,
     *     days: list<array{date: string, available: bool, remaining_quantity: int}>,
     *     blocked_ranges: list<array{start_at: string, end_at: string, source: string}>
     * }
     */
    public function getCalendarAvailability(
        Asset $asset,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        ?int $unitId = null,
    ): array {
        $asset->loadMissing('kitItems.componentAsset', 'kitItems.componentUnit', 'units');

        $days = [];
        $blockedRanges = [];
        $cursor = $startDate->startOfDay();
        $last = $endDate->startOfDay();

        // Collect blocked ranges for UI clarity on serialized/kit items
        if ($asset->asset_type === AssetType::Serialized) {
            $unitIds = $unitId !== null
                ? [$unitId]
                : $asset->units->pluck('id')->all();

            if ($unitIds !== []) {
                $loanRanges = DB::table('loan_items as li')
                    ->join('loans as l', 'l.id', '=', 'li.loan_id')
                    ->whereIn('li.asset_unit_id', $unitIds)
                    ->whereIn('li.status', [LoanItemStatus::Loaned->value, LoanItemStatus::PartiallyReturned->value])
                    ->whereIn('l.status', [LoanStatus::Active->value, LoanStatus::PartiallyReturned->value, LoanStatus::Overdue->value])
                    ->where('l.loaned_at', '<', $endDate->endOfDay())
                    ->where('li.due_at', '>', $startDate->startOfDay())
                    ->get(['l.loaned_at as start_at', 'li.due_at as end_at']);

                foreach ($loanRanges as $r) {
                    $blockedRanges[] = ['start_at' => (string) $r->start_at, 'end_at' => (string) $r->end_at, 'source' => 'loan'];
                }

                $resRanges = DB::table('reservation_items as ri')
                    ->join('reservations as r', 'r.id', '=', 'ri.reservation_id')
                    ->whereIn('ri.asset_unit_id', $unitIds)
                    ->where('r.status', ReservationStatus::Approved->value)
                    ->where('r.start_at', '<', $endDate->endOfDay())
                    ->where('r.end_at', '>', $startDate->startOfDay())
                    ->get(['r.start_at', 'r.end_at']);

                foreach ($resRanges as $r) {
                    $blockedRanges[] = ['start_at' => (string) $r->start_at, 'end_at' => (string) $r->end_at, 'source' => 'reservation'];
                }
            }
        }

        while ($cursor->lessThanOrEqualTo($last)) {
            $dayStart = $cursor->startOfDay();
            $dayEnd = $cursor->endOfDay();

            $remaining = match ($asset->asset_type) {
                AssetType::Bulk => $this->availableBulkQuantity($asset, $dayStart, $dayEnd),
                AssetType::Serialized => $this->countAvailableUnitsInWindow($asset, $dayStart, $dayEnd, $unitId),
                AssetType::Kit => $this->isKitAvailableInWindow($asset, $dayStart, $dayEnd) ? 1 : 0,
            };

            $days[] = [
                'date' => $cursor->toDateString(),
                'available' => $remaining > 0,
                'remaining_quantity' => $remaining,
            ];

            $cursor = $cursor->addDay();
        }

        return [
            'asset_id' => $asset->id,
            'asset_type' => $asset->asset_type->value,
            'total_quantity' => $asset->total_quantity,
            'days' => $days,
            'blocked_ranges' => $blockedRanges,
        ];
    }

    private function countAvailableUnitsInWindow(
        Asset $asset,
        CarbonInterface $start,
        CarbonInterface $end,
        ?int $unitId = null,
    ): int {
        $units = $unitId !== null
            ? $asset->units->where('id', $unitId)
            : $asset->units;

        $count = 0;
        foreach ($units as $unit) {
            if ($this->isUnitAvailableForWindow($unit, $start, $end)) {
                $count++;
            }
        }

        return $count;
    }

    private function isKitAvailableInWindow(Asset $kit, CarbonInterface $start, CarbonInterface $end): bool
    {
        if ($kit->kitItems->isEmpty() || $kit->status !== AssetStatus::Active) {
            return false;
        }

        foreach ($kit->kitItems as $component) {
            $compAsset = $component->componentAsset;
            if ($compAsset === null || $compAsset->status !== AssetStatus::Active) {
                return false;
            }

            if ($compAsset->asset_type === AssetType::Serialized) {
                if ($component->componentUnit !== null) {
                    if (! $this->isUnitAvailableForWindow($component->componentUnit, $start, $end)) {
                        return false;
                    }
                } else {
                    $compAsset->loadMissing('units');
                    if ($this->countAvailableUnitsInWindow($compAsset, $start, $end) < max(1, $component->quantity)) {
                        return false;
                    }
                }
            } else {
                if ($this->availableBulkQuantity($compAsset, $start, $end) < max(1, $component->quantity)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Checks unit window availability (allowing future slots even if currently loaned,
     * provided the active loan ends before $start, while blocking maintenance/retired/lost).
     */
    private function isUnitAvailableForWindow(
        AssetUnit $unit,
        CarbonInterface $reqStart,
        CarbonInterface $reqEnd,
        ?int $excludeReservationId = null,
    ): bool {
        if (in_array($unit->status, [UnitStatus::Maintenance, UnitStatus::Retired], true)) {
            return false;
        }

        if ($unit->condition === UnitCondition::Lost) {
            return false;
        }

        $hasOverlappingLoan = DB::table('loan_items as li')
            ->join('loans as l', 'l.id', '=', 'li.loan_id')
            ->where('li.asset_unit_id', $unit->id)
            ->whereIn('li.status', [LoanItemStatus::Loaned->value, LoanItemStatus::PartiallyReturned->value])
            ->whereIn('l.status', [LoanStatus::Active->value, LoanStatus::PartiallyReturned->value, LoanStatus::Overdue->value])
            ->where('l.loaned_at', '<', $reqEnd)
            ->where('li.due_at', '>', $reqStart)
            ->exists();

        if ($hasOverlappingLoan) {
            return false;
        }

        $hasOverlappingReservation = DB::table('reservation_items as ri')
            ->join('reservations as r', 'r.id', '=', 'ri.reservation_id')
            ->where('ri.asset_unit_id', $unit->id)
            ->where('r.status', ReservationStatus::Approved->value)
            ->when($excludeReservationId !== null, fn ($q) => $q->where('r.id', '!=', $excludeReservationId))
            ->where('r.start_at', '<', $reqEnd)
            ->where('r.end_at', '>', $reqStart)
            ->exists();

        return ! $hasOverlappingReservation;
    }
}
