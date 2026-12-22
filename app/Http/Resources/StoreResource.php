<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoreResource extends JsonResource
{
    /**
     * Transform the resource into an array  .
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'name' => $this->name,
            'username' => $this->username,
            'logo' => $this->logo ? asset('storage/' . $this->logo) : null,
            'about' => $this->about,
            'phone' => $this->phone,
            'address_id' => $this->address_id,
            'city' => $this->city,
            'address' => $this->address,
            'postal_code' => $this->postal_code,
            'is_verified' => $this->is_verified,
            'transaction_count' => $this->when(isset($this->transactions_count), (int) $this->transactions_count),
            'product_count' => $this->when(isset($this->products_count), (int) $this->products_count),
            'created_at' => $this->created_at,
        ];
    }
}
