<?php

namespace App\Actions\Assets;

use App\Actions\Assets\Support\AssetStateManager;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Services\CustomFieldValidator;
use Illuminate\Support\Facades\DB;

class UpdateUnit
{
    public function __construct(
        private readonly CustomFieldValidator $customFieldValidator,
        private readonly AssetStateManager $stateManager,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(AssetUnit $unit, array $data): AssetUnit
    {
        $unit->loadMissing('asset.category');

        $validatedAttributes = $this->customFieldValidator->validate(
            $unit->asset?->category?->custom_field_schema,
            $data['custom_attributes'] ?? null,
            requireMandatory: false,
        );

        return DB::transaction(function () use ($unit, $data, $validatedAttributes): AssetUnit {
            $lockedAsset = Asset::query()->whereKey($unit->asset_id)->lockForUpdate()->firstOrFail();
            $lockedUnit = AssetUnit::query()->whereKey($unit->id)->lockForUpdate()->firstOrFail();

            $lockedUnit->update([
                'location_id' => $data['location_id'] ?? $lockedUnit->location_id,
                'unit_code' => isset($data['unit_code']) ? strtoupper(trim((string) $data['unit_code'])) : $lockedUnit->unit_code,
                'serial_number' => $data['serial_number'] ?? null,
                'condition' => $data['condition'] ?? $lockedUnit->condition->value,
                'status' => $data['status'] ?? $lockedUnit->status->value,
                'acquired_at' => $data['acquired_at'] ?? null,
                'custom_attributes' => $validatedAttributes,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->stateManager->syncSerializedQuantities($lockedAsset);

            return $lockedUnit->fresh('location');
        });
    }
}
