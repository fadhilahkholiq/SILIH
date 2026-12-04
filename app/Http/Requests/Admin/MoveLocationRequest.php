<?php

namespace App\Http\Requests\Admin;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;

class MoveLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('move', Location::class) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'asset_unit_id' => ['nullable', 'integer', 'exists:asset_units,id'],
            'to_location_id' => ['required', 'integer', 'exists:locations,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
