<?php

namespace App\Actions\Assets;

use App\Models\Location;
use Illuminate\Support\Facades\DB;

class CreateLocation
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
    public function execute(array $data): Location
    {
        return DB::transaction(function () use ($data): Location {
            return Location::query()->create([
                'parent_id' => $data['parent_id'] ?? null,
                'code' => strtoupper(trim($data['code'])),
                'name' => $data['name'],
                'address' => $data['address'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }
}
