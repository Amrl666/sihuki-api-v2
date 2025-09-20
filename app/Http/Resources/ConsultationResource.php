<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsultationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'user_id' => $this->user_id,
            'provider_id' => $this->provider_id,
            'category_id' => $this->category_id,
            'provider' => $this->whenLoaded('provider'),
            'category' => $this->whenLoaded('category'),
            'created_at' => $this->created_at,
        ];
    }
}



