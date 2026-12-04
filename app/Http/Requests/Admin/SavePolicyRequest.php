<?php

namespace App\Http\Requests\Admin;

use App\Models\LendingPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', LendingPolicy::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $policy = $this->route('policy');

        return [
            'category_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
                Rule::unique('lending_policies', 'category_id')->ignore($policy?->id),
            ],
            'max_active_items' => ['required', 'integer', 'min:1', 'max:500'],
            'max_loan_days' => ['required', 'integer', 'min:1', 'max:365'],
            'max_renewals' => ['required', 'integer', 'min:0', 'max:20'],
            'grace_period_days' => ['required', 'integer', 'min:0', 'max:30'],
            'auto_suspend_overdue_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'require_bast' => ['boolean'],
            'require_deposit' => ['boolean'],
        ];
    }
}
