<?php

namespace App\Actions\Assets\Support;

use App\Enums\AssetType;
use App\Enums\UnitStatus;
use App\Models\Asset;
use App\Models\AssetKitItem;
use App\Models\AssetUnit;
use App\Models\Setting;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssetStateManager
{
    public function syncSerializedQuantities(Asset $lockedAsset): void
    {
        if ($lockedAsset->asset_type !== AssetType::Serialized) {
            return;
        }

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
    }

    /**
     * Validate and replace kit component items for a kit asset, rejecting circular references.
     *
     * @param  array<int, array{component_asset_id: int, component_unit_id?: ?int, quantity?: int}>  $kitItems
     *
     * @throws ValidationException
     */
    public function syncKitItems(Asset $lockedKit, array $kitItems): void
    {
        if ($lockedKit->asset_type !== AssetType::Kit) {
            $lockedKit->kitItems()->delete();

            return;
        }

        if ($kitItems === []) {
            throw ValidationException::withMessages([
                'kit_items' => [__('catalog.kit_requires_components')],
            ]);
        }

        $componentIds = collect($kitItems)
            ->pluck('component_asset_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->sort()
            ->values();

        if ($componentIds->contains($lockedKit->id)) {
            throw ValidationException::withMessages([
                'kit_items' => [__('catalog.kit_circular_reference')],
            ]);
        }

        // Lock component assets in deterministic ascending ID order.
        $components = Asset::query()
            ->whereIn('id', $componentIds->all())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($components->count() !== $componentIds->count()) {
            throw ValidationException::withMessages([
                'kit_items' => [__('catalog.kit_invalid_component')],
            ]);
        }

        foreach ($componentIds as $componentId) {
            $component = $components->get($componentId);
            if ($component !== null && $component->asset_type === AssetType::Kit) {
                if ($this->hasPathTo($component->id, $lockedKit->id)) {
                    throw ValidationException::withMessages([
                        'kit_items' => [__('catalog.kit_circular_reference')],
                    ]);
                }
            }
        }

        $lockedKit->kitItems()->delete();

        foreach ($kitItems as $item) {
            $componentAssetId = (int) $item['component_asset_id'];
            $componentUnitId = ! empty($item['component_unit_id']) ? (int) $item['component_unit_id'] : null;

            if ($componentUnitId !== null) {
                $unitValid = AssetUnit::query()
                    ->where('id', $componentUnitId)
                    ->where('asset_id', $componentAssetId)
                    ->exists();

                if (! $unitValid) {
                    throw ValidationException::withMessages([
                        'kit_items' => [__('catalog.kit_invalid_unit')],
                    ]);
                }
            }

            AssetKitItem::query()->create([
                'kit_asset_id' => $lockedKit->id,
                'component_asset_id' => $componentAssetId,
                'component_unit_id' => $componentUnitId,
                'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
            ]);
        }
    }

    public function generateUniqueUnitCode(Asset $asset): string
    {
        $prefix = (string) (Setting::query()->where('key', 'numbering.unit_prefix')->value('value') ?? 'AST');
        $year = now()->format('Y');
        $base = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $prefix.'-'.$year.'-'.$asset->id) ?: 'AST-'.$year);
        $seq = AssetUnit::withTrashed()->where('asset_id', $asset->id)->count() + 1;

        do {
            $code = sprintf('%s-%04d', $base, $seq);
            $seq++;
        } while (AssetUnit::withTrashed()->where('unit_code', $code)->exists());

        return $code;
    }

    public function generateUniqueSlug(string $name, ?int $ignoreAssetId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'asset';
        $slug = $baseSlug;
        $suffix = 1;

        while (
            Asset::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreAssetId !== null, fn ($q) => $q->where('id', '!=', $ignoreAssetId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    private function hasPathTo(int $startKitId, int $targetAssetId): bool
    {
        $visited = [];
        $queue = [$startKitId];

        while ($queue !== []) {
            $currentId = array_shift($queue);

            if ($currentId === $targetAssetId) {
                return true;
            }

            if (in_array($currentId, $visited, true)) {
                continue;
            }

            $visited[] = $currentId;

            $childIds = AssetKitItem::query()
                ->where('kit_asset_id', $currentId)
                ->pluck('component_asset_id')
                ->all();

            foreach ($childIds as $childId) {
                if (! in_array((int) $childId, $visited, true)) {
                    $queue[] = (int) $childId;
                }
            }
        }

        return false;
    }
}
