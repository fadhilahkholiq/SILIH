<?php

namespace App\Http\Requests\Admin;

use App\Enums\UnitCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $maintenance = $this->route('maintenance');

        return $maintenance !== null && ($this->user()?->can('update', $maintenance) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'next_maintenance_at' => ['nullable', 'date'],
            'unit_condition' => ['nullable', Rule::in(UnitCondition::checkoutValues())],
            'description' => ['nullable', 'string'],
        ];
    }
}
