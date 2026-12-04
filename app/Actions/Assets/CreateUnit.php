<?php

namespace App\Actions\Assets;

use App\Actions\Assets\Support\AssetStateManager;
use App\Enums\AssetType;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Services\CustomFieldValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateUnit
{
    public function __construct(
        private readonly CustomFieldValidator $customFieldValidator,
        private readonly AssetStateManager $stateManager,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Asset $asset, array $data): AssetUnit
    {
        $asset->loadMissing('category');

        $validatedAttributes = $this->customFieldValidator->validate(
            $asset->category?->custom_field_schema,
            $data['custom_attributes'] ?? null,
            requireMandatory: false,
        );

        return DB::transaction(function () use ($asset, $data, $validatedAttributes): AssetUnit {
            $lockedAsset = Asset::query()->whereKey($asset->id)->lockForUpdate()->firstOrFail();

            if ($lockedAsset->asset_type !== AssetType::Serialized) {
                throw ValidationException::withMessages([
                    'asset_id' => [__('catalog.serialized_only_action')],
                ]);
            }

            $unitCode = ! empty($data['unit_code'])
                ? strtoupper(trim((string) $data['unit_code']))
                : $this->stateManager->generateUniqueUnitCode($lockedAsset);

            $unit = AssetUnit::query()->create([
                'asset_id' => $lockedAsset->id,
                'location_id' => $data['location_id'] ?? $lockedAsset->location_id,
                'unit_code' => $unitCode,
                'qr_token' => Str::uuid()->toString(),
                'serial_number' => $data['serial_number'] ?? null,
                'condition' => $data['condition'] ?? UnitCondition::Good->value,
                'status' => $data['status'] ?? UnitStatus::Available->value,
                'acquired_at' => $data['acquired_at'] ?? null,
                'custom_attributes' => $validatedAttributes,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->stateManager->syncSerializedQuantities($lockedAsset);

            return $unit->fresh('location');
        });
    }
}
