<?php

namespace App\Http\Requests\Api;

use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'asset_name' => ['required', 'string', 'min:3', 'max:100'],
            'environment' => ['required', Rule::in(Asset::ENVIRONMENTS)],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
