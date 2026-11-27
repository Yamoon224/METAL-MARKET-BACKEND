<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Models\ProductVariant;
use App\Modules\Promotions\Services\FlashSaleService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductVariant */
class ProductVariantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $effectivePrice = app(FlashSaleService::class)->effectivePrice($this->resource);

        $baseline = $this->compare_at_price && $this->compare_at_price > $this->price
            ? $this->compare_at_price
            : $this->price;

        $bestPrice = min($effectivePrice, $this->price);

        return [
            'id' => $this->id,
            'label' => $this->label,
            'sku' => $this->sku,
            'unit' => $this->unit,
            'price' => $this->price,
            'compare_at_price' => $this->compare_at_price,
            'effective_price' => $effectivePrice,
            'discount_percent' => $baseline > $bestPrice
                ? (int) round((($baseline - $bestPrice) / $baseline) * 100)
                : null,
            'stock_quantity' => $this->stock_quantity,
            'is_active' => $this->is_active,
        ];
    }
}
