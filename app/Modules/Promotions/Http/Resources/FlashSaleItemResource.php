<?php

namespace App\Modules\Promotions\Http\Resources;

use App\Models\FlashSaleItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FlashSaleItem */
class FlashSaleItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $variant = $this->productVariant;
        $product = $variant?->product;

        return [
            'id' => $this->id,
            'product_variant_id' => $this->product_variant_id,
            'sale_price' => $this->sale_price,
            'variant_label' => $variant?->label,
            'unit' => $variant?->unit,
            'original_price' => $variant?->price,
            'discount_percent' => $variant && $variant->price > 0
                ? (int) round((($variant->price - $this->sale_price) / $variant->price) * 100)
                : null,
            'product_name' => $product?->name,
            'product_slug' => $product?->slug,
            'product_image_path' => $product?->image_path,
        ];
    }
}
