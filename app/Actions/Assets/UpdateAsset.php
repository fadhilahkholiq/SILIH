<?php

namespace App\Actions\Assets;

use App\Actions\Assets\Support\AssetStateManager;
use App\Enums\AssetType;
use App\Models\Asset;
use App\Models\Category;
use App\Services\CustomFieldValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpdateAsset
{
    public function __construct(
        private readonly CustomFieldValidator $customFieldValidator,
        private readonly AssetStateManager $stateManager,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Asset $asset, array $data, ?UploadedFile $image = null, bool $removeImage = false): Asset
    {
        $category = Category::query()->findOrFail($data['category_id']);
        $validatedAttributes = $this->customFieldValidator->validate(
            $category->custom_field_schema,
            $data['custom_attributes'] ?? null,
            requireMandatory: true,
        );

        $oldImagePath = $asset->image_path;
        $newImagePath = $oldImagePath;

        if ($removeImage) {
            $newImagePath = null;
        }

        if ($image !== null) {
            $newImagePath = $image->store('assets', 'public');
        }

        $updated = DB::transaction(function () use ($asset, $data, $validatedAttributes, $newImagePath): Asset {
            $lockedAsset = Asset::query()->whereKey($asset->id)->lockForUpdate()->firstOrFail();

            $slug = $lockedAsset->name !== $data['name']
                ? $this->stateManager->generateUniqueSlug((string) $data['name'], $lockedAsset->id)
                : $lockedAsset->slug;

            $lockedAsset->update([
                'category_id' => $data['category_id'],
                'location_id' => $data['location_id'] ?? null,
                'sku' => strtoupper(trim((string) $data['sku'])),
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'usage_guide' => $data['usage_guide'] ?? null,
                'image_path' => $newImagePath,
                'is_public' => (bool) ($data['is_public'] ?? true),
                'custom_attributes' => $validatedAttributes,
                'checklist_template' => empty($data['checklist_template']) ? null : array_values(array_filter($data['checklist_template'])),
                'requires_approval' => $data['requires_approval'] ?? null,
                'deposit_amount' => $data['deposit_amount'] ?? 0,
                'status' => $data['status'] ?? $lockedAsset->status->value,
            ]);

            if ($lockedAsset->asset_type === AssetType::Kit && array_key_exists('kit_items', $data)) {
                $this->stateManager->syncKitItems($lockedAsset, $data['kit_items'] ?? []);
            }

            return $lockedAsset->fresh(['category', 'location', 'units', 'kitItems.componentAsset']);
        });

        if ($oldImagePath !== null && $oldImagePath !== $newImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return $updated;
    }
}
