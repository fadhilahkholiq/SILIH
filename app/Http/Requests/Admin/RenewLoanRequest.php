<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RenewLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $loan = $this->route('loan');

        return $loan !== null && ($this->user()?->can('renew', $loan) ?? false);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'due_at' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string'],
            'policy_override' => ['boolean'],
        ];
    }
}
