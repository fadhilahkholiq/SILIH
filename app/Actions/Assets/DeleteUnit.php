<?php

namespace App\Actions\Assets;

use App\Actions\Assets\Support\AssetStateManager;
use App\Models\Asset;
use App\Models\AssetUnit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteUnit
{
    public function __construct(
        private readonly AssetStateManager $stateManager,
    ) {}

    public function execute(AssetUnit $unit): void
    {
        if ($unit->loanItems()->exists() || $unit->reservationItems()->exists()) {
            throw ValidationException::withMessages([
                'unit' => [__('catalog.unit_has_transactions')],
            ]);
        }

        DB::transaction(function () use ($unit): void {
            $lockedAsset = Asset::query()->whereKey($unit->asset_id)->lockForUpdate()->firstOrFail();
            $lockedUnit = AssetUnit::query()->whereKey($unit->id)->lockForUpdate()->firstOrFail();

            $lockedUnit->delete();
            $this->stateManager->syncSerializedQuantities($lockedAsset);
        });
    }
}
