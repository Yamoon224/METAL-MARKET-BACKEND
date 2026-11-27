<?php

namespace Tests\Unit\Orders;

use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use App\Models\ProductVariant;
use App\Models\SiteSetting;
use App\Modules\Orders\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $orderService;

    protected function setUp(): void
    {
        parent::setUp();

        SiteSetting::factory()->create(['key' => 'whatsapp_number', 'value' => '2250700000000']);

        $this->orderService = app(OrderService::class);
    }

    public function test_create_from_cart_snapshots_names_and_computes_totals(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 10000, 'stock_quantity' => 10]);

        $order = $this->orderService->createFromCart(
            [
                'customer_name' => 'Jean Kouassi',
                'customer_phone' => '0707070707',
                'delivery_address' => 'Cocody, Abidjan',
            ],
            [['product_variant_id' => $variant->id, 'quantity' => 3]],
        );

        $this->assertSame(30000, $order->total);
        $this->assertSame($variant->product->name, $order->items->first()->product_name_snapshot);
        $this->assertSame($variant->label, $order->items->first()->variant_label_snapshot);
    }

    public function test_create_from_cart_uses_active_flash_sale_price(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 10000, 'stock_quantity' => 10]);
        $flashSale = FlashSale::factory()->create([
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'is_active' => true,
        ]);
        FlashSaleItem::factory()->create([
            'flash_sale_id' => $flashSale->id,
            'product_variant_id' => $variant->id,
            'sale_price' => 7000,
        ]);

        $order = $this->orderService->createFromCart(
            ['customer_name' => 'A', 'customer_phone' => 'B', 'delivery_address' => 'C'],
            [['product_variant_id' => $variant->id, 'quantity' => 2]],
        );

        $this->assertSame(14000, $order->total);
        $this->assertSame(7000, $order->items->first()->unit_price);
    }

    public function test_build_whatsapp_link_includes_reference_and_total(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 5000, 'stock_quantity' => 10]);
        $order = $this->orderService->createFromCart(
            ['customer_name' => 'A', 'customer_phone' => 'B', 'delivery_address' => 'C'],
            [['product_variant_id' => $variant->id, 'quantity' => 1]],
        );

        $link = $this->orderService->buildWhatsappLink($order);

        $this->assertStringStartsWith('https://wa.me/2250700000000?text=', $link);
        $this->assertStringContainsString(rawurlencode($order->reference), $link);
        $this->assertStringContainsString(rawurlencode((string) $order->total), $link);
    }

    public function test_update_status_rejects_invalid_status(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 10]);
        $order = $this->orderService->createFromCart(
            ['customer_name' => 'A', 'customer_phone' => 'B', 'delivery_address' => 'C'],
            [['product_variant_id' => $variant->id, 'quantity' => 1]],
        );

        $this->expectException(InvalidArgumentException::class);

        $this->orderService->updateStatus($order, 'not-a-real-status');
    }
}
