<?php

namespace App\Http\Requests\Admin;

use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $asset = $this->route('asset');

        return $asset !== null && ($this->user()?->can('update', $asset) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'unit_code' => ['nullable', 'string', 'max:60', Rule::unique('asset_units', 'unit_code')],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'condition' => ['nullable', Rule::in(UnitCondition::values())],
            'status' => ['nullable', Rule::in(UnitStatus::values())],
            'acquired_at' => ['nullable', 'date'],
            'custom_attributes' => ['nullable', 'array'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
