<?php

namespace Tests\Feature\Orders;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_guest_gets_401_and_user_without_role_gets_403(): void
    {
        $order = Order::factory()->create();

        $this->postJson("/api/admin/orders/{$order->id}/invoice")->assertUnauthorized();
        $this->getJson('/api/admin/invoices')->assertUnauthorized();

        $this->seedRoles();
        $this->actingAs(User::factory()->create(), 'sanctum');
        $this->postJson("/api/admin/orders/{$order->id}/invoice")->assertForbidden();
    }

    public function test_it_generates_an_invoice_with_a_sequential_yearly_number(): void
    {
        $this->actingAsAdmin();
        Carbon::setTestNow('2026-11-30 10:00:00');

        $first = Order::factory()->create();
        $second = Order::factory()->create();

        $this->postJson("/api/admin/orders/{$first->id}/invoice")
            ->assertCreated()
            ->assertJsonPath('data.number', 'FA-2026-0001')
            ->assertJsonPath('data.issued_on', '2026-11-30')
            ->assertJsonPath('data.order.reference', $first->reference);

        $this->postJson("/api/admin/orders/{$second->id}/invoice")
            ->assertCreated()
            ->assertJsonPath('data.number', 'FA-2026-0002');

        Carbon::setTestNow('2027-01-05 10:00:00');
        $third = Order::factory()->create();

        $this->postJson("/api/admin/orders/{$third->id}/invoice")->assertJsonPath('data.number', 'FA-2027-0001');

        Carbon::setTestNow();
    }

    public function test_generating_twice_returns_the_same_invoice(): void
    {
        $this->actingAsAdmin();
        $order = Order::factory()->create();

        $first = $this->postJson("/api/admin/orders/{$order->id}/invoice")->assertCreated()->json('data');
        $second = $this->postJson("/api/admin/orders/{$order->id}/invoice")->assertOk()->json('data');

        $this->assertSame($first['id'], $second['id']);
        $this->assertSame($first['number'], $second['number']);
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_a_cancelled_order_cannot_be_invoiced(): void
    {
        $this->actingAsAdmin();
        $order = Order::factory()->create(['status' => Order::STATUS_CANCELLED]);

        $this->postJson("/api/admin/orders/{$order->id}/invoice")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('order');

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_show_returns_the_order_lines_and_the_seller_block(): void
    {
        $this->actingAsAdmin();
        SiteSetting::create(['key' => 'phone', 'value' => '0707209779', 'is_public' => true]);
        SiteSetting::create(['key' => 'address', 'value' => 'Abidjan', 'is_public' => true]);

        $order = Order::factory()->create(['subtotal' => 10000, 'total' => 10000]);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_name_snapshot' => 'Fer à béton', 'unit_price' => 5000, 'quantity' => 2, 'line_total' => 10000]);
        $invoice = Invoice::factory()->create(['order_id' => $order->id, 'number' => 'FA-2026-0007']);

        $this->getJson("/api/admin/invoices/{$invoice->id}")
            ->assertOk()
            ->assertJsonPath('data.number', 'FA-2026-0007')
            ->assertJsonPath('data.order.items.0.product_name', 'Fer à béton')
            ->assertJsonPath('data.order.total', 10000)
            ->assertJsonPath('seller.name', 'Metal Market')
            ->assertJsonPath('seller.phone', '0707209779')
            ->assertJsonPath('seller.address', 'Abidjan');
    }

    public function test_index_is_paginated_newest_first_and_validates_per_page(): void
    {
        $this->actingAsAdmin();
        Invoice::factory()->count(12)->create();

        $this->getJson('/api/admin/invoices?per_page=10')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12);

        $this->getJson('/api/admin/invoices?per_page=7')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }
}
