<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductCategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent' => new ProductCategoryResource($this->parent),
            'image' => asset('storage/' . $this->image),
            'name' => $this->name,
            'slug' => $this->slug,
            'tagline' => $this->tagline,
            'description' => $this->description,
            'product_count' => $this->products_count ?? $this->products()->count(),
            'childerns' => ProductCategoryResource::collection($this->whenLoaded('childerns')),
        ];
    }
}
