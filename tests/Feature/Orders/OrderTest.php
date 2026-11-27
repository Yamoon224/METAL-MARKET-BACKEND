<?php

namespace Tests\Feature\Orders;

use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();

        SiteSetting::factory()->create(['key' => 'whatsapp_number', 'value' => '2250700000000']);
    }

    public function test_it_creates_an_order_with_server_computed_total_and_ignores_client_supplied_price(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 15000, 'stock_quantity' => 10]);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Jean Kouassi',
            'customer_phone' => '0707070707',
            'delivery_address' => 'Cocody, Abidjan',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity' => 2, 'price' => 1],
            ],
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.total', 30000);
        $response->assertJsonPath('data.items.0.unit_price', 15000);
        $this->assertStringStartsWith('https://wa.me/', $response->json('whatsapp_link'));
    }

    public function test_active_flash_sale_price_is_used_for_the_order_total(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 15000, 'stock_quantity' => 10]);
        $flashSale = FlashSale::factory()->create([
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'is_active' => true,
        ]);
        FlashSaleItem::factory()->create([
            'flash_sale_id' => $flashSale->id,
            'product_variant_id' => $variant->id,
            'sale_price' => 12000,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Awa Traoré',
            'customer_phone' => '0101010101',
            'delivery_address' => 'Yopougon, Abidjan',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity' => 1],
            ],
        ]);

        $response->assertCreated()->assertJsonPath('data.total', 12000);
    }

    public function test_stock_is_decremented_after_a_successful_order(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 5]);

        $this->postJson('/api/orders', [
            'customer_name' => 'Jean Kouassi',
            'customer_phone' => '0707070707',
            'delivery_address' => 'Cocody, Abidjan',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity' => 3],
            ],
        ])->assertCreated();

        $this->assertSame(2, $variant->fresh()->stock_quantity);
    }

    public function test_ordering_more_than_available_stock_fails_without_side_effects(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 2]);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Jean Kouassi',
            'customer_phone' => '0707070707',
            'delivery_address' => 'Cocody, Abidjan',
            'items' => [
                ['product_variant_id' => $variant->id, 'quantity' => 5],
            ],
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame(2, $variant->fresh()->stock_quantity);
        $this->assertSame(0, Order::count());
    }

    public function test_guest_cannot_access_admin_order_routes(): void
    {
        $this->getJson('/api/admin/orders')->assertUnauthorized();
    }

    public function test_admin_can_list_filter_and_transition_order_status(): void
    {
        $this->actingAsAdmin();
        Order::factory()->create(['status' => Order::STATUS_PENDING]);
        $confirmed = Order::factory()->create(['status' => Order::STATUS_CONFIRMED]);

        $this->getJson('/api/admin/orders?status=confirmed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $confirmed->id);

        $response = $this->patchJson("/api/admin/orders/{$confirmed->id}/status", ['status' => 'delivered']);

        $response->assertOk()->assertJsonPath('data.status', 'delivered');
        $this->assertSame('delivered', $confirmed->fresh()->status);
    }
}
