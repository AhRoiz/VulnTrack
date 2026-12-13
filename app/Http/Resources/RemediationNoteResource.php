<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RemediationNoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vulnerability_id' => $this->vulnerability_id,
            'user_id' => $this->user_id,
            'patch_summary' => $this->patch_summary,
            'commit_url' => $this->commit_url,
            'created_at' => $this->created_at?->toIso8601String(),
            'author' => new UserResource($this->whenLoaded('user')),
        ];
    }
}
