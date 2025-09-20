<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'consultation_id' => $this->consultation_id,
            'sender_id' => $this->sender_id,
            'content' => $this->content,
            'read_at' => $this->read_at,
            'created_at' => $this->created_at,
        ];
    }
}






