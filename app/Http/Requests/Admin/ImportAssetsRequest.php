<?php

namespace App\Http\Requests\Admin;

use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;

class ImportAssetsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('import', Asset::class) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ];
    }
}
