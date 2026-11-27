<?php

namespace App\Modules\Promotions\Services;

use App\Models\FlashSale;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Date;

class FlashSaleService
{
    /**
     * @return Collection<int, FlashSale>
     */
    public function activeSales(): Collection
    {
        $now = Date::now();

        return FlashSale::query()
            ->where('is_active', true)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->with('items.productVariant.product')
            ->get();
    }

    public function activeDiscountFor(ProductVariant $variant): ?int
    {
        $now = Date::now();

        $salePrice = FlashSale::query()
            ->where('is_active', true)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->whereHas('items', fn ($query) => $query->where('product_variant_id', $variant->id))
            ->with(['items' => fn ($query) => $query->where('product_variant_id', $variant->id)])
            ->get()
            ->flatMap(fn (FlashSale $sale) => $sale->items)
            ->min('sale_price');

        return $salePrice !== null ? (int) $salePrice : null;
    }

    public function effectivePrice(ProductVariant $variant): int
    {
        return $this->activeDiscountFor($variant) ?? $variant->price;
    }
}
