<?php

namespace App\Actions\Assets;

use App\Models\Location;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateLocation
{
    /**
     * @param  array{
     *     parent_id?: ?int,
     *     code: string,
     *     name: string,
     *     address?: ?string,
     *     notes?: ?string
     * }  $data
     */
    public function execute(Location $location, array $data): Location
    {
        $parentId = $data['parent_id'] ?? null;

        if ($parentId !== null) {
            if ($parentId === $location->id || $this->wouldCreateCycle($location->id, $parentId)) {
                throw ValidationException::withMessages([
                    'parent_id' => [__('catalog.circular_parent_location')],
                ]);
            }
        }

        return DB::transaction(function () use ($location, $data, $parentId): Location {
            $location->update([
                'parent_id' => $parentId,
                'code' => strtoupper(trim($data['code'])),
                'name' => $data['name'],
                'address' => $data['address'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            return $location->fresh();
        });
    }

    private function wouldCreateCycle(int $locationId, int $targetParentId): bool
    {
        $visited = [$locationId];
        $currentId = $targetParentId;

        while ($currentId !== null) {
            if (in_array($currentId, $visited, true)) {
                return true;
            }
            $visited[] = $currentId;
            $currentId = Location::query()->whereKey($currentId)->value('parent_id');
        }

        return false;
    }
}
