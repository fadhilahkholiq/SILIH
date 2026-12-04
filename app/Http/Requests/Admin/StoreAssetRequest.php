<?php

namespace App\Http\Requests\Admin;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Asset::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'asset_type' => ['required', Rule::in(AssetType::values())],
            'sku' => ['required', 'string', 'max:60', Rule::unique('assets', 'sku')],
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'usage_guide' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:webp,jpeg,jpg,png', 'max:2048'],
            'is_public' => ['boolean'],
            'total_quantity' => ['nullable', 'integer', 'min:0'],
            'initial_units_count' => ['nullable', 'integer', 'min:0', 'max:200'],
            'custom_attributes' => ['nullable', 'array'],
            'checklist_template' => ['nullable', 'array'],
            'checklist_template.*' => ['string', 'max:191'],
            'requires_approval' => ['nullable', 'boolean'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', Rule::in(AssetStatus::values())],
            'kit_items' => ['nullable', 'array'],
            'kit_items.*.component_asset_id' => ['required_with:kit_items', 'integer', 'exists:assets,id'],
            'kit_items.*.component_unit_id' => ['nullable', 'integer', 'exists:asset_units,id'],
            'kit_items.*.quantity' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
