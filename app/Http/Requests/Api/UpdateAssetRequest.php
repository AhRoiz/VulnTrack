<?php

namespace App\Http\Requests\Api;

use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'asset_name' => ['sometimes', 'required', 'string', 'min:3', 'max:100'],
            'environment' => ['sometimes', 'required', Rule::in(Asset::ENVIRONMENTS)],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
