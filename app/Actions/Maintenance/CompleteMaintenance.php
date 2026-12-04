<?php

namespace App\Actions\Maintenance;

use App\Enums\MaintenanceStatus;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\Maintenance;
use App\Services\AvailabilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompleteMaintenance
{
    public function __construct(
        private readonly AvailabilityService $availability,
    ) {}

    /**
     * @param  array{
     *     vendor_name?: ?string,
     *     cost?: float|int|string|null,
     *     next_maintenance_at?: ?string,
     *     unit_condition?: ?string,
     *     description?: ?string
     * }  $data
     */
    public function execute(Maintenance $maintenance, array $data = []): Maintenance
    {
        return DB::transaction(function () use ($maintenance, $data): Maintenance {
            $locked = Maintenance::query()->whereKey($maintenance->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [MaintenanceStatus::Scheduled, MaintenanceStatus::InProgress], true)) {
                throw ValidationException::withMessages([
                    'maintenance' => [__('maintenance.already_finished')],
                ]);
            }

            $lockedAssets = $this->availability->lockAssetsWithParentKits([$locked->asset_id]);
            $asset = $lockedAssets->get($locked->asset_id)
                ?? Asset::query()->whereKey($locked->asset_id)->lockForUpdate()->firstOrFail();

            if ($locked->asset_unit_id !== null) {
                $unit = AssetUnit::query()->whereKey($locked->asset_unit_id)->lockForUpdate()->firstOrFail();
                if ($unit->status === UnitStatus::Maintenance) {
                    $unit->update([
                        'status' => UnitStatus::Available->value,
                        'condition' => $data['unit_condition'] ?? UnitCondition::Good->value,
                    ]);
                }
            }

            $locked->update([
                'status' => MaintenanceStatus::Completed->value,
                'started_at' => $locked->started_at ?? now(),
                'completed_at' => now(),
                'vendor_name' => $data['vendor_name'] ?? $locked->vendor_name,
                'cost' => $data['cost'] ?? $locked->cost,
                'next_maintenance_at' => $data['next_maintenance_at'] ?? $locked->next_maintenance_at,
                'description' => $data['description'] ?? $locked->description,
            ]);

            $this->availability->syncAssetsAndParentKits([$asset->id]);

            return $locked->fresh(['asset', 'assetUnit']);
        });
    }
}
