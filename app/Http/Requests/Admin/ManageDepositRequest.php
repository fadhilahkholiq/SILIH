<?php

namespace App\Http\Requests\Admin;

use App\Enums\DepositStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManageDepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        $loan = $this->route('loan');

        return $loan !== null && ($this->user()?->can('manageDeposit', $loan) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([DepositStatus::Returned->value, DepositStatus::Forfeited->value])],
            'notes' => ['nullable', 'string'],
        ];
    }
}
