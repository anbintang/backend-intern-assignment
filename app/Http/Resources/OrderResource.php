<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $items = $this->relationLoaded('items') ? $this->items : collect();

        return [
            'id' => $this->id,
            'status' => $this->status,
            'customer' => [
                'name' => $this->customer_name,
                'email' => $this->customer_email,
            ],
            'summary' => [
                'items_count' => (int) $items->sum('qty'),
                'total_price' => number_format((float) $this->total_price, 2, '.', ''),
            ],
            'items' => OrderItemResource::collection($items),
            'created_at' => optional($this->created_at)?->toISOString(),
        ];
    }
}