<?php

namespace App\Http\Requests\Member;

use App\Models\RenewalRequest;
use Illuminate\Foundation\Http\FormRequest;

class SubmitRenewalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $loan = $this->route('loan');

        return $loan !== null && ($this->user()?->can('createForLoan', [RenewalRequest::class, $loan]) ?? false);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'requested_due_at' => ['required', 'date', 'after:now'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
