<?php

namespace App\Actions\Assets;

use App\Models\Asset;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteAsset
{
    public function execute(Asset $asset): void
    {
        if ($asset->loanItems()->exists() || $asset->reservationItems()->exists()) {
            throw ValidationException::withMessages([
                'asset' => [__('catalog.asset_has_transactions')],
            ]);
        }

        DB::transaction(function () use ($asset): void {
            $lockedAsset = Asset::query()->whereKey($asset->id)->lockForUpdate()->firstOrFail();
            $lockedAsset->units()->delete();
            $lockedAsset->kitItems()->delete();
            $lockedAsset->delete();
        });
    }
}
