<?php

namespace App\Actions\Maintenance;

use App\Enums\IncidentResolution;
use App\Enums\IncidentSeverity;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\IncidentReport;
use App\Models\User;
use App\Services\AvailabilityService;
use Illuminate\Support\Facades\DB;

class ReportIncident
{
    public function __construct(
        private readonly AvailabilityService $availability,
    ) {}

    /**
     * @param  array{
     *     loan_item_id?: ?int,
     *     asset_id: int,
     *     asset_unit_id?: ?int,
     *     severity: string,
     *     description: string
     * }  $data
     */
    public function execute(array $data, User $reporter): IncidentReport
    {
        return DB::transaction(function () use ($data, $reporter): IncidentReport {
            $lockedAssets = $this->availability->lockAssetsWithParentKits([(int) $data['asset_id']]);
            $asset = $lockedAssets->get((int) $data['asset_id'])
                ?? Asset::query()->whereKey($data['asset_id'])->lockForUpdate()->firstOrFail();
            $severity = IncidentSeverity::from((string) $data['severity']);

            if (! empty($data['asset_unit_id'])) {
                $unit = AssetUnit::query()
                    ->where('asset_id', $asset->id)
                    ->whereKey($data['asset_unit_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                match ($severity) {
                    IncidentSeverity::MinorDamage => $unit->update([
                        'condition' => UnitCondition::NeedsRepair->value,
                    ]),
                    IncidentSeverity::MajorDamage => $unit->update([
                        'condition' => UnitCondition::Damaged->value,
                        'status' => UnitStatus::Maintenance->value,
                    ]),
                    IncidentSeverity::Lost => $unit->update([
                        'condition' => UnitCondition::Lost->value,
                        'status' => UnitStatus::Retired->value,
                    ]),
                };
            }

            $incident = IncidentReport::query()->create([
                'loan_item_id' => $data['loan_item_id'] ?? null,
                'asset_id' => $asset->id,
                'asset_unit_id' => $data['asset_unit_id'] ?? null,
                'reported_by' => $reporter->id,
                'severity' => $severity->value,
                'resolution' => IncidentResolution::Open->value,
                'description' => $data['description'],
            ]);

            $this->availability->syncAssetsAndParentKits([$asset->id]);

            return $incident->fresh(['asset', 'assetUnit', 'reporter']);
        });
    }
}
