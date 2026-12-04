<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBorrowerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $borrower = $this->route('borrower');

        return $borrower !== null && ($this->user()?->can('update', $borrower) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $borrower = $this->route('borrower');

        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('borrowers', 'user_id')->ignore($borrower?->id)],
            'member_code' => ['nullable', 'string', 'max:50', Rule::unique('borrowers', 'member_code')->ignore($borrower?->id)],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:191'],
            'organization_unit' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string'],
            'identity_type' => ['nullable', 'string', 'max:30'],
            'identity_number' => ['nullable', 'string', 'max:60'],
            'is_suspended' => ['boolean'],
            'suspension_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
