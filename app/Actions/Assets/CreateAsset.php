<?php

namespace App\Actions\Assets;

use App\Actions\Assets\Support\AssetStateManager;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\Category;
use App\Services\CustomFieldValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateAsset
{
    public function __construct(
        private readonly CustomFieldValidator $customFieldValidator,
        private readonly AssetStateManager $stateManager,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?UploadedFile $image = null): Asset
    {
        $category = Category::query()->findOrFail($data['category_id']);
        $validatedAttributes = $this->customFieldValidator->validate(
            $category->custom_field_schema,
            $data['custom_attributes'] ?? null,
            requireMandatory: true,
        );

        $imagePath = $image !== null ? $image->store('assets', 'public') : null;

        return DB::transaction(function () use ($data, $validatedAttributes, $imagePath): Asset {
            $type = $data['asset_type'] instanceof AssetType
                ? $data['asset_type']
                : AssetType::from((string) $data['asset_type']);

            $initialQty = max(0, (int) ($data['total_quantity'] ?? ($type === AssetType::Bulk ? 1 : 0)));

            $asset = Asset::query()->create([
                'category_id' => $data['category_id'],
                'location_id' => $data['location_id'] ?? null,
                'asset_type' => $type->value,
                'sku' => strtoupper(trim((string) $data['sku'])),
                'qr_token' => Str::uuid()->toString(),
                'name' => $data['name'],
                'slug' => $this->stateManager->generateUniqueSlug((string) $data['name']),
                'description' => $data['description'] ?? null,
                'usage_guide' => $data['usage_guide'] ?? null,
                'image_path' => $imagePath,
                'is_public' => (bool) ($data['is_public'] ?? true),
                'total_quantity' => $type === AssetType::Kit ? 1 : ($type === AssetType::Bulk ? $initialQty : 0),
                'available_quantity' => $type === AssetType::Kit ? 1 : ($type === AssetType::Bulk ? $initialQty : 0),
                'custom_attributes' => $validatedAttributes,
                'checklist_template' => empty($data['checklist_template']) ? null : array_values(array_filter($data['checklist_template'])),
                'requires_approval' => $data['requires_approval'] ?? null,
                'deposit_amount' => $data['deposit_amount'] ?? 0,
                'status' => ($data['status'] ?? AssetStatus::Active->value),
            ]);

            if ($type === AssetType::Serialized) {
                $unitsCount = max(0, (int) ($data['initial_units_count'] ?? $initialQty));
                for ($i = 0; $i < $unitsCount; $i++) {
                    AssetUnit::query()->create([
                        'asset_id' => $asset->id,
                        'location_id' => $asset->location_id,
                        'unit_code' => $this->stateManager->generateUniqueUnitCode($asset),
                        'qr_token' => Str::uuid()->toString(),
                        'condition' => UnitCondition::Good->value,
                        'status' => UnitStatus::Available->value,
                    ]);
                }

                $this->stateManager->syncSerializedQuantities($asset);
            }

            if ($type === AssetType::Kit) {
                $this->stateManager->syncKitItems($asset, $data['kit_items'] ?? []);
            }

            return $asset->fresh(['category', 'location', 'units', 'kitItems.componentAsset']);
        });
    }
}
