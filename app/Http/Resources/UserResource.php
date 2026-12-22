<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profilePicture = null;

        if (!empty($this->profile_picture)) {
            $profilePicture = asset('storage/' . $this->profile_picture);
        } elseif ($this->relationLoaded('buyers') && $this->buyers?->profile_picture) {
            $profilePicture = asset('storage/' . $this->buyers->profile_picture);
        } elseif ($this->relationLoaded('store') && $this->store?->logo) {
            $profilePicture = asset('storage/' . $this->store->logo);
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->whenLoaded('roles', fn () => $this->roles->first()?->name),
            'profile_picture' => $profilePicture,
            'store' => $this->whenLoaded('store', fn () => $this->store ? [
                'id' => $this->store->id,
                'name' => $this->store->name,
                'username' => $this->store->username,
                'logo' => $this->store->logo ? asset('storage/' . $this->store->logo) : null,
                'phone' => $this->store->phone,
            ] : null),
            'buyer' => $this->whenLoaded('buyers', fn () => $this->buyers ? [
                'id' => $this->buyers->id,
                'profile_picture' => $this->buyers->profile_picture ? asset('storage/' . $this->buyers->profile_picture) : null,
                'phone_number' => $this->buyers->phone_number,
            ] : null),
            'permissions' => $this->when(isset($this->permissions), fn () => $this->permissions),
            'token' => $this->when(isset($this->token), fn () => $this->token),
            'created_at' => $this->created_at,
        ];
    }
}
