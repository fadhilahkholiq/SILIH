<?php

namespace App\Http\Requests\Member;

use App\Models\Waitlist;
use Illuminate\Foundation\Http\FormRequest;

class JoinWaitlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Waitlist::class) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'desired_start_at' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }
}
