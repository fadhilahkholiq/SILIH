<?php

namespace App\Http\Requests\Admin;

use App\Enums\IncidentSeverity;
use App\Models\IncidentReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', IncidentReport::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'asset_unit_id' => ['nullable', 'integer', 'exists:asset_units,id'],
            'severity' => ['required', Rule::in(IncidentSeverity::values())],
            'description' => ['required', 'string'],
        ];
    }
}
