<?php

namespace App\Actions\Maintenance;

use App\Enums\IncidentResolution;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\IncidentReport;
use App\Services\AvailabilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResolveIncident
{
    public function __construct(
        private readonly AvailabilityService $availability,
    ) {}

    public function execute(
        IncidentReport $incident,
        IncidentResolution $resolution,
        ?string $notes = null,
    ): IncidentReport {
        if ($resolution === IncidentResolution::Open) {
            throw ValidationException::withMessages([
                'resolution' => [__('maintenance.invalid_resolution')],
            ]);
        }

        return DB::transaction(function () use ($incident, $resolution, $notes): IncidentReport {
            $locked = IncidentReport::query()->whereKey($incident->id)->lockForUpdate()->firstOrFail();

            if ($locked->resolution !== IncidentResolution::Open) {
                throw ValidationException::withMessages([
                    'resolution' => [__('maintenance.incident_already_resolved')],
                ]);
            }

            $lockedAssets = $this->availability->lockAssetsWithParentKits([$locked->asset_id]);
            $asset = $lockedAssets->get($locked->asset_id)
                ?? Asset::query()->whereKey($locked->asset_id)->lockForUpdate()->firstOrFail();

            if ($locked->asset_unit_id !== null) {
                $unit = AssetUnit::query()->whereKey($locked->asset_unit_id)->lockForUpdate()->firstOrFail();

                if (in_array($resolution, [IncidentResolution::Repaired, IncidentResolution::Replaced], true)) {
                    $unit->update([
                        'condition' => UnitCondition::Good->value,
                        'status' => UnitStatus::Available->value,
                    ]);
                } elseif ($resolution === IncidentResolution::WrittenOff) {
                    $unit->update([
                        'status' => UnitStatus::Retired->value,
                    ]);
                }
            }

            $locked->update([
                'resolution' => $resolution->value,
                'resolution_notes' => $notes,
                'resolved_at' => now(),
            ]);

            $this->availability->syncAssetsAndParentKits([$asset->id]);

            return $locked->fresh(['asset', 'assetUnit']);
        });
    }
}
