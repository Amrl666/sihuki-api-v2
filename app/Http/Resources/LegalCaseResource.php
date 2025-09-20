<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LegalCaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'case_number' => $this->case_number,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'progress' => $this->progress,
            'contact_method' => $this->contact_method,
            'contact_info' => $this->contact_info,
            'payment_status' => $this->payment_status,
            'service_fee' => $this->service_fee,
            'attachments' => $this->attachments,
            'admin_notes' => $this->admin_notes,
            'provider_notes' => $this->provider_notes,
            'provider_id' => $this->provider_id,
            'assigned_at' => $this->assigned_at,
            'completed_at' => $this->completed_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                ];
            }),
            'category' => $this->whenLoaded('category', function () {
                return [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                    'description' => $this->category->description,
                ];
            }),
            'provider' => $this->whenLoaded('provider', function () {
                return [
                    'id' => $this->provider->id,
                    'name' => $this->provider->full_name,
                    'specialization' => $this->provider->specialization,
                ];
            }),
            'transactions' => $this->whenLoaded('transactions', function () {
                return $this->transactions->map(function ($transaction) {
                    return [
                        'id' => $transaction->id,
                        'amount' => $transaction->amount,
                        'status' => $transaction->status,
                        'payment_method' => $transaction->payment_method,
                        'created_at' => $transaction->created_at,
                    ];
                });
            }),
        ];
    }
}






