<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'account_type' => $this->isStudent() ? $this->account_type : null,
            'is_guest' => $this->isGuest(),
            'created_at' => $this->created_at,
        ];
    }
}
