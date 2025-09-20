<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProviderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'specialization' => $this->specialization,
            'is_online' => (bool) $this->is_online,
            'price_label' => 'Rp ' . number_format($this->price_per_session, 0, ',', '.') . ' per konsultasi',
        ];
    }
}






