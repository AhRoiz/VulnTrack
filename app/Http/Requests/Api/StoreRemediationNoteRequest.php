<?php

namespace App\Http\Requests\Api;

use App\Models\Vulnerability;
use Illuminate\Foundation\Http\FormRequest;

class StoreRemediationNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Vulnerability|null $vulnerability */
        $vulnerability = $this->route('vulnerability');

        if ($user === null || $vulnerability === null) {
            return false;
        }

        if ($user->hasRole('admin', 'analyst')) {
            return true;
        }

        return $user->role === 'developer' && (int) $vulnerability->assignee_id === (int) $user->id;
    }

    public function rules(): array
    {
        return [
            'patch_summary' => ['required', 'string', 'min:10', 'max:3000'],
            'commit_url' => ['required', 'url:http,https', 'max:500'],
        ];
    }
}
