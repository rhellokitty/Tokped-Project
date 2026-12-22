<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductReviewResource extends JsonResource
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
            'transaction_id' => $this->transaction_id,
            'product_id' => $this->product_id,
            'transaction' => $this->whenLoaded('transaction', function () {
                return [
                    'id' => $this->transaction->id,
                    'code' => $this->transaction->code,
                    'buyer' => $this->transaction->buyer
                        ? new BuyerResource($this->transaction->buyer)
                        : null,
                ];
            }),
            'rating' => (int) $this->rating,
            'review' => $this->riview,
            'created_at' => $this->created_at,
        ];
    }
}
