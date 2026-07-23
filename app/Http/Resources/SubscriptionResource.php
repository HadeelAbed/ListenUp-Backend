<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plan' => $this->plan,
            'price' => (float) $this->price,
            'status' => $this->status,
            'payment_reference' => $this->payment_reference,
            'started_at' => $this->started_at?->toISOString(),
            'expires_at' => $this->expires_at?->toISOString(),
            'is_active' => $this->status === 'active',
            'days_remaining' => $this->expires_at
                ? max(0, (int) now()->diffInDays($this->expires_at))
                : null,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
