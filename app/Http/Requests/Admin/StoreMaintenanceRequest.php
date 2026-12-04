<?php

namespace App\Http\Requests\Admin;

use App\Enums\MaintenanceType;
use App\Models\Maintenance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Maintenance::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'asset_unit_id' => ['nullable', 'integer', 'exists:asset_units,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'type' => ['required', Rule::in(MaintenanceType::values())],
            'description' => ['required', 'string'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'scheduled_at' => ['nullable', 'date'],
            'next_maintenance_at' => ['nullable', 'date'],
            'start_immediately' => ['boolean'],
        ];
    }
}
