<?php

namespace App\Http\Requests\Admin;

use App\Enums\RenewalRequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewRenewalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $renewalRequest = $this->route('renewalRequest');

        return $renewalRequest !== null && ($this->user()?->can('review', $renewalRequest) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([RenewalRequestStatus::Approved->value, RenewalRequestStatus::Rejected->value])],
            'review_notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
