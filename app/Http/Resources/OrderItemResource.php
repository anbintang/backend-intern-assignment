<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = $this->whenLoaded('product');

        return [
            'id' => $this->id,
            'qty' => (int) $this->qty,
            'price' => number_format((float) $this->price, 2, '.', ''),
            'subtotal' => number_format((float) $this->subtotal, 2, '.', ''),

            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'price' => number_format((float) $product->price, 2, '.', ''),
            ] : null,
        ];
    }
}