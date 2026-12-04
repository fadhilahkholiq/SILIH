<?php

namespace App\Http\Requests\Admin;

use App\Enums\DepositType;
use App\Enums\UnitCondition;
use App\Models\Loan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Loan::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'borrower_id' => ['required', 'integer', 'exists:borrowers,id'],
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id'],
            'due_at' => ['required', 'date', 'after:now'],
            'purpose' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'borrower_signature' => ['nullable', 'string'],
            'operator_signature' => ['nullable', 'string'],
            'policy_override' => ['boolean'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.asset_id' => ['required', 'integer', 'exists:assets,id'],
            'items.*.asset_unit_id' => ['nullable', 'integer', 'exists:asset_units,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.condition_out' => ['required', Rule::in(UnitCondition::checkoutValues())],
            'items.*.checklist_results' => ['nullable', 'array'],
            'items.*.checklist_results.*.item' => ['required_with:items.*.checklist_results', 'string', 'max:191'],
            'items.*.checklist_results.*.checked' => ['required_with:items.*.checklist_results', 'boolean'],
            'items.*.checklist_results.*.note' => ['nullable', 'string', 'max:255'],
            'items.*.notes' => ['nullable', 'string'],
            'items.*.photos' => ['nullable', 'array', 'max:5'],
            'items.*.photos.*' => ['file', 'mimes:webp,jpeg,jpg,png', 'max:2048'],

            'deposit' => ['nullable', 'array'],
            'deposit.type' => ['nullable', Rule::in(DepositType::values())],
            'deposit.amount' => ['nullable', 'numeric', 'min:0'],
            'deposit.description' => ['nullable', 'string', 'max:191'],
            'deposit.notes' => ['nullable', 'string'],
        ];
    }
}
