<?php

namespace App\Actions\Assets;

use App\Enums\AssetType;
use App\Models\Asset;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdjustBulkStock
{
    public function execute(Asset $asset, int $delta, ?string $reason = null): Asset
    {
        return DB::transaction(function () use ($asset, $delta, $reason): Asset {
            $locked = Asset::query()->whereKey($asset->id)->lockForUpdate()->firstOrFail();

            if ($locked->asset_type !== AssetType::Bulk) {
                throw ValidationException::withMessages([
                    'delta' => [__('catalog.bulk_only_action')],
                ]);
            }

            $nextTotal = $locked->total_quantity + $delta;
            $nextAvailable = $locked->available_quantity + $delta;

            if ($nextTotal < 0 || $nextAvailable < 0) {
                throw ValidationException::withMessages([
                    'delta' => [__('catalog.stock_cannot_be_negative')],
                ]);
            }

            $locked->update([
                'total_quantity' => $nextTotal,
                'available_quantity' => $nextAvailable,
            ]);

            if ($reason !== null && $reason !== '') {
                activity()
                    ->performedOn($locked)
                    ->withProperties(['delta' => $delta, 'reason' => $reason])
                    ->log('bulk_stock_adjusted');
            }

            return $locked->fresh();
        });
    }
}
