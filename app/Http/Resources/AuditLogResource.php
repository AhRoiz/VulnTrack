<?php

namespace App\Http\Resources;

use App\Support\UiHelper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vulnerability_id' => $this->vulnerability_id,
            'ticket_code' => UiHelper::ticketCode($this->vulnerability_id),
            'user_id' => $this->user_id,
            'action' => $this->action,
            'old_status' => $this->old_status,
            'new_status' => $this->new_status,
            'timestamp' => $this->timestamp?->toIso8601String(),
            'actor' => new UserResource($this->whenLoaded('user')),
            'vulnerability_title' => $this->whenLoaded('vulnerability', fn () => $this->vulnerability?->title),
        ];
    }
}
