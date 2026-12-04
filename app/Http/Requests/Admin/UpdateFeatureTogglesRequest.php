<?php

namespace App\Http\Requests\Admin;

use App\Services\FeatureToggleService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFeatureTogglesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $rules = [
            'features' => ['required', 'array'],
        ];

        foreach (array_keys(FeatureToggleService::DEFAULTS) as $key) {
            $rules["features.{$key}"] = ['required', 'boolean'];
        }

        return $rules;
    }
}
