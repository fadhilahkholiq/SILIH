<?php

namespace App\Http\Requests\Admin;

use App\Enums\CustomFieldType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category !== null && ($this->user()?->can('update', $category) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash'],
            'description' => ['nullable', 'string'],
            'requires_approval' => ['nullable', 'boolean'],
            'custom_field_schema' => ['nullable', 'array'],
            'custom_field_schema.*.key' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/', 'distinct'],
            'custom_field_schema.*.label' => ['required', 'string', 'max:120'],
            'custom_field_schema.*.type' => ['required', Rule::in(CustomFieldType::values())],
            'custom_field_schema.*.required' => ['boolean'],
            'custom_field_schema.*.options' => ['nullable', 'array'],
            'custom_field_schema.*.options.*' => ['string', 'max:120'],
        ];
    }
}
