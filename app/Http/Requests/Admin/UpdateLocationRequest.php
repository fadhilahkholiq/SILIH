<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->route('location');

        return $location !== null && ($this->user()?->can('update', $location) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $location = $this->route('location');

        return [
            'parent_id' => ['nullable', 'integer', 'exists:locations,id'],
            'code' => ['required', 'string', 'max:40', Rule::unique('locations', 'code')->ignore($location?->id)],
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
