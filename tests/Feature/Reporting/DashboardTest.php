<?php

namespace Tests\Feature\Reporting;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\QuoteRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_guest_gets_401_and_user_without_role_gets_403(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();

        $this->seedRoles();
        $this->actingAs(User::factory()->create(), 'sanctum');
        $this->getJson('/api/admin/dashboard')->assertForbidden();
    }

    public function test_it_returns_the_expected_shape_with_default_30_days(): void
    {
        $this->actingAsAdmin();
        Order::factory()->create(['status' => Order::STATUS_PENDING]);
        QuoteRequest::factory()->create();

        $response = $this->getJson('/api/admin/dashboard');

        $response->assertOk()
            ->assertJsonStructure(['data' => [
                'pending_orders', 'new_quotes', 'products_count', 'categories_count',
                'low_stock', 'sales_by_day', 'revenue_total', 'orders_total', 'days',
            ]])
            ->assertJsonPath('data.days', 30)
            ->assertJsonPath('data.pending_orders', 1)
            ->assertJsonPath('data.new_quotes', 1)
            ->assertJsonCount(30, 'data.sales_by_day');
    }

    public function test_days_parameter_controls_the_window_and_invalid_values_are_rejected(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/dashboard?days=7')->assertOk()->assertJsonCount(7, 'data.sales_by_day');
        $this->getJson('/api/admin/dashboard?days=90')->assertOk()->assertJsonCount(90, 'data.sales_by_day');
        $this->getJson('/api/admin/dashboard?days=15')->assertUnprocessable()->assertJsonValidationErrors('days');
    }

    public function test_low_stock_lists_only_active_low_stock_variants_ascending_and_capped_at_ten(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['is_active' => true]);
        $inactiveProduct = Product::factory()->create(['is_active' => false]);

        ProductVariant::factory()->create(['product_id' => $product->id, 'stock_quantity' => 50]);
        ProductVariant::factory()->inactive()->create(['product_id' => $product->id, 'stock_quantity' => 1]);
        ProductVariant::factory()->create(['product_id' => $inactiveProduct->id, 'stock_quantity' => 2]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'stock_quantity' => 10, 'label' => 'Limite']);
        ProductVariant::factory()->create(['product_id' => $product->id, 'stock_quantity' => 0, 'label' => 'Rupture']);

        $lowStock = $this->getJson('/api/admin/dashboard')->json('data.low_stock');

        $this->assertSame(['Rupture', 'Limite'], array_column($lowStock, 'variant_label'));
        $this->assertSame([0, 10], array_column($lowStock, 'stock_quantity'));
        $this->assertSame($product->name, $lowStock[0]['product_name']);

        ProductVariant::factory()->count(12)->create(['product_id' => $product->id, 'stock_quantity' => 5]);
        $this->getJson('/api/admin/dashboard')->assertJsonCount(10, 'data.low_stock');
    }

    public function test_sales_by_day_is_zero_filled_and_excludes_cancelled_orders(): void
    {
        $this->actingAsAdmin();
        $today = Carbon::today();

        Order::factory()->create(['total' => 10000, 'subtotal' => 10000, 'created_at' => $today->copy()->setHour(10)]);
        Order::factory()->create(['total' => 5000, 'subtotal' => 5000, 'status' => Order::STATUS_DELIVERED, 'created_at' => $today->copy()->setHour(15)]);
        Order::factory()->create(['total' => 99999, 'subtotal' => 99999, 'status' => Order::STATUS_CANCELLED, 'created_at' => $today]);
        Order::factory()->create(['total' => 2000, 'subtotal' => 2000, 'created_at' => $today->copy()->subDays(2)]);
        Order::factory()->create(['total' => 777, 'subtotal' => 777, 'created_at' => $today->copy()->subDays(40)]);

        $data = $this->getJson('/api/admin/dashboard?days=7')->assertOk()->json('data');
        $byDate = collect($data['sales_by_day'])->keyBy('date');

        $this->assertSame(2, $byDate[$today->toDateString()]['orders']);
        $this->assertSame(15000, $byDate[$today->toDateString()]['revenue']);
        $this->assertSame(1, $byDate[$today->copy()->subDays(2)->toDateString()]['orders']);
        $this->assertSame(0, $byDate[$today->copy()->subDays(1)->toDateString()]['orders']);
        $this->assertSame(0, $byDate[$today->copy()->subDays(1)->toDateString()]['revenue']);
        $this->assertSame(17000, $data['revenue_total']);
        $this->assertSame(3, $data['orders_total']);
        $this->assertSame($today->copy()->subDays(6)->toDateString(), $data['sales_by_day'][0]['date']);
        $this->assertSame($today->toDateString(), $data['sales_by_day'][6]['date']);
    }

    public function test_custom_range_is_inclusive_and_only_counts_orders_inside_it(): void
    {
        $this->actingAsAdmin();
        $today = Carbon::today();
        $from = $today->copy()->subDays(20);
        $to = $today->copy()->subDays(18);

        Order::factory()->create(['total' => 1000, 'subtotal' => 1000, 'created_at' => $from->copy()->setHour(8)]);
        Order::factory()->create(['total' => 2000, 'subtotal' => 2000, 'created_at' => $to->copy()->setHour(23)]);
        Order::factory()->create(['total' => 9999, 'subtotal' => 9999, 'created_at' => $to->copy()->addDay()->setHour(1)]);
        Order::factory()->create(['total' => 8888, 'subtotal' => 8888, 'created_at' => $from->copy()->subDay()->setHour(23)]);

        $data = $this->getJson('/api/admin/dashboard?from='.$from->toDateString().'&to='.$to->toDateString())
            ->assertOk()
            ->json('data');

        $this->assertCount(3, $data['sales_by_day']);
        $this->assertSame(3, $data['days']);
        $this->assertSame($from->toDateString(), $data['from']);
        $this->assertSame($to->toDateString(), $data['to']);
        $this->assertSame(3000, $data['revenue_total']);
        $this->assertSame(2, $data['orders_total']);
    }

    public function test_custom_range_is_validated(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/dashboard?from=2026-11-01')->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson('/api/admin/dashboard?from=2026-11-10&to=2026-11-01')->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson('/api/admin/dashboard?from=nope&to=2026-11-01')->assertUnprocessable()->assertJsonValidationErrors('from');
        $this->getJson('/api/admin/dashboard?from=2024-01-01&to=2026-01-01')->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson('/api/admin/dashboard?from=2026-11-01&to=2026-11-01')->assertOk()->assertJsonCount(1, 'data.sales_by_day');
    }
}
