<?php

namespace App\Http\Requests\Admin;

use App\Enums\UnitCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckinLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $loan = $this->route('loan');

        return $loan !== null && ($this->user()?->can('checkin', $loan) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.loan_item_id' => ['required', 'integer', 'exists:loan_items,id'],
            'items.*.quantity_returned' => ['required', 'integer', 'min:1'],
            'items.*.condition_in' => ['required', Rule::in(UnitCondition::values())],
            'items.*.checklist_results' => ['nullable', 'array'],
            'items.*.checklist_results.*.item' => ['required_with:items.*.checklist_results', 'string', 'max:191'],
            'items.*.checklist_results.*.checked' => ['required_with:items.*.checklist_results', 'boolean'],
            'items.*.checklist_results.*.note' => ['nullable', 'string', 'max:255'],
            'items.*.notes' => ['nullable', 'string'],
            'items.*.photos' => ['nullable', 'array', 'max:5'],
            'items.*.photos.*' => ['file', 'mimes:webp,jpeg,jpg,png', 'max:2048'],
        ];
    }
}
