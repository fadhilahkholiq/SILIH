<?php

namespace App\Actions\Maintenance;

use App\Enums\AssetType;
use App\Enums\MaintenanceStatus;
use App\Enums\UnitStatus;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\Maintenance;
use App\Models\User;
use App\Services\AvailabilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StartMaintenance
{
    public function __construct(
        private readonly AvailabilityService $availability,
    ) {}

    /**
     * Create or start an in-progress maintenance record and block unit/bulk availability.
     *
     * @param  array{
     *     asset_id: int,
     *     asset_unit_id?: ?int,
     *     quantity?: int,
     *     type: string,
     *     description: string,
     *     vendor_name?: ?string,
     *     cost?: float|int|string|null,
     *     scheduled_at?: ?string,
     *     next_maintenance_at?: ?string,
     *     start_immediately?: bool
     * }  $data
     */
    public function execute(array $data, User $actor): Maintenance
    {
        return DB::transaction(function () use ($data, $actor): Maintenance {
            $lockedAssets = $this->availability->lockAssetsWithParentKits([(int) $data['asset_id']]);
            $asset = $lockedAssets->get((int) $data['asset_id'])
                ?? Asset::query()->whereKey($data['asset_id'])->lockForUpdate()->firstOrFail();
            $startImmediately = (bool) ($data['start_immediately'] ?? true);
            $quantity = max(1, (int) ($data['quantity'] ?? 1));

            $unit = null;
            if (! empty($data['asset_unit_id'])) {
                $unit = AssetUnit::query()
                    ->where('asset_id', $asset->id)
                    ->whereKey($data['asset_unit_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($startImmediately && in_array($unit->status, [UnitStatus::Loaned, UnitStatus::Retired], true)) {
                    throw ValidationException::withMessages([
                        'asset_unit_id' => [__('maintenance.unit_cannot_maintain')],
                    ]);
                }
            } elseif ($asset->asset_type === AssetType::Serialized) {
                throw ValidationException::withMessages([
                    'asset_unit_id' => [__('maintenance.unit_required_for_serialized')],
                ]);
            } elseif ($asset->asset_type === AssetType::Bulk && $startImmediately) {
                $available = $this->availability->availableBulkQuantity($asset, now(), now()->addMinute());
                if ($available < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => [__('maintenance.insufficient_bulk_for_maintenance', ['available' => $available])],
                    ]);
                }
            }

            $maintenance = Maintenance::query()->create([
                'asset_id' => $asset->id,
                'asset_unit_id' => $unit?->id,
                'quantity' => $unit !== null ? 1 : $quantity,
                'type' => $data['type'],
                'status' => $startImmediately
                    ? MaintenanceStatus::InProgress->value
                    : MaintenanceStatus::Scheduled->value,
                'description' => $data['description'],
                'vendor_name' => $data['vendor_name'] ?? null,
                'cost' => $data['cost'] ?? 0,
                'scheduled_at' => $data['scheduled_at'] ?? null,
                'started_at' => $startImmediately ? now() : null,
                'next_maintenance_at' => $data['next_maintenance_at'] ?? null,
                'logged_by' => $actor->id,
            ]);

            if ($startImmediately) {
                if ($unit !== null) {
                    $unit->update(['status' => UnitStatus::Maintenance->value]);
                }
                $this->availability->syncAssetsAndParentKits([$asset->id]);
            }

            return $maintenance->fresh(['asset', 'assetUnit', 'logger']);
        });
    }

    public function beginScheduled(Maintenance $maintenance): Maintenance
    {
        return DB::transaction(function () use ($maintenance): Maintenance {
            $locked = Maintenance::query()->whereKey($maintenance->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== MaintenanceStatus::Scheduled) {
                throw ValidationException::withMessages([
                    'maintenance' => [__('maintenance.only_scheduled_can_start')],
                ]);
            }

            $lockedAssets = $this->availability->lockAssetsWithParentKits([$locked->asset_id]);
            $asset = $lockedAssets->get($locked->asset_id)
                ?? Asset::query()->whereKey($locked->asset_id)->lockForUpdate()->firstOrFail();

            if ($locked->asset_unit_id !== null) {
                $unit = AssetUnit::query()->whereKey($locked->asset_unit_id)->lockForUpdate()->firstOrFail();
                if (in_array($unit->status, [UnitStatus::Loaned, UnitStatus::Retired], true)) {
                    throw ValidationException::withMessages([
                        'maintenance' => [__('maintenance.unit_cannot_maintain')],
                    ]);
                }
                $unit->update(['status' => UnitStatus::Maintenance->value]);
            } elseif ($asset->asset_type === AssetType::Bulk) {
                $available = $this->availability->availableBulkQuantity($asset, now(), now()->addMinute());
                if ($available < $locked->quantity) {
                    throw ValidationException::withMessages([
                        'maintenance' => [__('maintenance.insufficient_bulk_for_maintenance', ['available' => $available])],
                    ]);
                }
            }

            $locked->update([
                'status' => MaintenanceStatus::InProgress->value,
                'started_at' => now(),
            ]);

            $this->availability->syncAssetsAndParentKits([$asset->id]);

            return $locked->fresh(['asset', 'assetUnit']);
        });
    }
}
