<?php

namespace App\Actions\Assets;

use App\Models\Location;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteLocation
{
    public function execute(Location $location): void
    {
        if ($location->assets()->exists() || $location->assetUnits()->exists()) {
            throw ValidationException::withMessages([
                'location' => [__('catalog.location_in_use')],
            ]);
        }

        DB::transaction(function () use ($location): void {
            $location->children()->update(['parent_id' => $location->parent_id]);
            $location->delete();
        });
    }
}
