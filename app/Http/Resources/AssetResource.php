<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'asset_name' => $this->asset_name,
            'environment' => $this->environment,
            'description' => $this->description,
            'open_findings_count' => $this->whenCounted('open_findings_count', fn () => (int) $this->open_findings_count),
            'total_findings_count' => $this->whenCounted('total_findings_count', fn () => (int) $this->total_findings_count),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
