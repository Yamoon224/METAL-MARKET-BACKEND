<?php

namespace Tests\Unit\Promotions;

use App\Models\FlashSale;
use App\Models\ProductVariant;
use App\Modules\Promotions\Services\FlashSaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlashSaleServiceTest extends TestCase
{
    use RefreshDatabase;

    private FlashSaleService $flashSaleService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->flashSaleService = new FlashSaleService;
    }

    public function test_active_discount_is_null_when_no_sale_applies(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 5000]);

        $this->assertNull($this->flashSaleService->activeDiscountFor($variant));
        $this->assertSame(5000, $this->flashSaleService->effectivePrice($variant));
    }

    public function test_active_discount_returns_sale_price_when_a_sale_is_running(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 5000]);
        $flashSale = FlashSale::factory()->create();
        $flashSale->items()->create(['product_variant_id' => $variant->id, 'sale_price' => 4000]);

        $this->assertSame(4000, $this->flashSaleService->activeDiscountFor($variant));
        $this->assertSame(4000, $this->flashSaleService->effectivePrice($variant));
    }

    public function test_sale_outside_its_time_window_is_ignored(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 5000]);
        $pastSale = FlashSale::factory()->past()->create();
        $pastSale->items()->create(['product_variant_id' => $variant->id, 'sale_price' => 1000]);

        $upcomingSale = FlashSale::factory()->upcoming()->create();
        $upcomingSale->items()->create(['product_variant_id' => $variant->id, 'sale_price' => 2000]);

        $this->assertNull($this->flashSaleService->activeDiscountFor($variant));
        $this->assertSame(5000, $this->flashSaleService->effectivePrice($variant));
    }

    public function test_inactive_sale_is_ignored_even_within_its_time_window(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 5000]);
        $flashSale = FlashSale::factory()->inactive()->create();
        $flashSale->items()->create(['product_variant_id' => $variant->id, 'sale_price' => 1000]);

        $this->assertNull($this->flashSaleService->activeDiscountFor($variant));
    }

    public function test_the_lowest_price_wins_when_sales_overlap(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 5000]);

        $saleA = FlashSale::factory()->create();
        $saleA->items()->create(['product_variant_id' => $variant->id, 'sale_price' => 4000]);

        $saleB = FlashSale::factory()->create();
        $saleB->items()->create(['product_variant_id' => $variant->id, 'sale_price' => 3500]);

        $this->assertSame(3500, $this->flashSaleService->activeDiscountFor($variant));
    }
}
