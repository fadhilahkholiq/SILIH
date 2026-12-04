<?php

namespace App\Actions\Assets;

use App\Models\Asset;
use App\Models\AssetLocationMovement;
use App\Models\AssetUnit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MoveLocation
{
    /**
     * Record a physical location transfer for an asset or serialized unit.
     *
     * @param  array{
     *     asset_id: int,
     *     asset_unit_id?: ?int,
     *     to_location_id: int,
     *     quantity?: int,
     *     notes?: ?string
     * }  $data
     */
    public function execute(array $data, User $actor): AssetLocationMovement
    {
        return DB::transaction(function () use ($data, $actor): AssetLocationMovement {
            $asset = Asset::query()->whereKey($data['asset_id'])->lockForUpdate()->firstOrFail();

            $unit = null;
            $fromLocationId = $asset->location_id;

            if (! empty($data['asset_unit_id'])) {
                $unit = AssetUnit::query()
                    ->where('asset_id', $asset->id)
                    ->whereKey($data['asset_unit_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $fromLocationId = $unit->location_id ?? $asset->location_id;
            }

            if ($fromLocationId === (int) $data['to_location_id']) {
                throw ValidationException::withMessages([
                    'to_location_id' => [__('catalog.location_same_as_current')],
                ]);
            }

            if ($unit !== null) {
                $unit->update(['location_id' => $data['to_location_id']]);
            } else {
                $asset->update(['location_id' => $data['to_location_id']]);
            }

            return AssetLocationMovement::query()->create([
                'asset_id' => $asset->id,
                'asset_unit_id' => $unit?->id,
                'from_location_id' => $fromLocationId,
                'to_location_id' => $data['to_location_id'],
                'quantity' => $unit !== null ? 1 : max(1, (int) ($data['quantity'] ?? 1)),
                'moved_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
                'moved_at' => now(),
            ]);
        });
    }
}
