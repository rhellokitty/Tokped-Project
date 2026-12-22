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
            'parent' => new ProductCategoryResource($this->whenLoaded('parent')),
            'image' => $this->image ? asset('storage/' . $this->image) : null,
            'name' => $this->name,
            'slug' => $this->slug,
            'tagline' => $this->tagline,
            'description' => $this->description,
            'product_count' => $this->when(isset($this->products_count), (int) $this->products_count),
            'childern_count' => $this->when(isset($this->childerns_count), (int) $this->childerns_count),
            'childerns' => ProductCategoryResource::collection($this->whenLoaded('childerns')),
        ];
    }
}
