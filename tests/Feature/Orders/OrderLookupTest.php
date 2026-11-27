<?php

namespace Tests\Feature\Orders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderLookupTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(): Order
    {
        SiteSetting::factory()->create(['key' => 'whatsapp_number', 'value' => '2250700000000']);
        $order = Order::factory()->create([
            'reference' => 'CMD-ABCD1234',
            'customer_phone' => '0707209779',
        ]);
        OrderItem::factory()->create(['order_id' => $order->id]);

        return $order;
    }

    public function test_it_returns_the_order_and_whatsapp_link_when_both_match(): void
    {
        $this->makeOrder();

        $this->getJson('/api/orders/lookup?reference=CMD-ABCD1234&phone=0707209779')
            ->assertOk()
            ->assertJsonPath('data.reference', 'CMD-ABCD1234')
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('whatsapp_link', fn ($link) => str_starts_with($link, 'https://wa.me/'));
    }

    public function test_phone_formatting_variants_match(): void
    {
        $this->makeOrder();

        $this->getJson('/api/orders/lookup?reference=CMD-ABCD1234&phone='.urlencode('+225 07 07 20 97 79'))
            ->assertOk();
    }

    public function test_wrong_phone_returns_404(): void
    {
        $this->makeOrder();

        $this->getJson('/api/orders/lookup?reference=CMD-ABCD1234&phone=0101010101')
            ->assertNotFound()
            ->assertJsonPath('message', 'Commande introuvable.');
    }

    public function test_wrong_reference_returns_the_same_404(): void
    {
        $this->makeOrder();

        $this->getJson('/api/orders/lookup?reference=CMD-ZZZZZZZZ&phone=0707209779')
            ->assertNotFound()
            ->assertJsonPath('message', 'Commande introuvable.');
    }

    public function test_missing_params_return_422(): void
    {
        $this->getJson('/api/orders/lookup')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reference', 'phone']);
    }
}
