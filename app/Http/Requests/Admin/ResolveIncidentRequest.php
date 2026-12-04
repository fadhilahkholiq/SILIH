<?php

namespace App\Http\Requests\Admin;

use App\Enums\IncidentResolution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $incident = $this->route('incident');

        return $incident !== null && ($this->user()?->can('update', $incident) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'resolution' => [
                'required',
                Rule::in([
                    IncidentResolution::Repaired->value,
                    IncidentResolution::Replaced->value,
                    IncidentResolution::WrittenOff->value,
                ]),
            ],
            'resolution_notes' => ['nullable', 'string'],
        ];
    }
}
