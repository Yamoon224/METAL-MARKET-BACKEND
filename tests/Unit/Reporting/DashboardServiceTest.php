<?php

namespace Tests\Unit\Reporting;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Modules\Reporting\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    private DashboardService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new DashboardService;
    }

    public function test_sales_by_day_returns_one_zero_filled_entry_per_day_oldest_first(): void
    {
        $sales = $this->service->salesByDay(7);

        $this->assertCount(7, $sales);
        $this->assertSame(Carbon::today()->subDays(6)->toDateString(), $sales[0]['date']);
        $this->assertSame(Carbon::today()->toDateString(), $sales[6]['date']);
        $this->assertSame(0, array_sum(array_column($sales, 'revenue')));
    }

    public function test_sales_by_day_sums_orders_of_the_same_day_and_ignores_cancelled(): void
    {
        Order::factory()->create(['total' => 3000, 'subtotal' => 3000, 'created_at' => Carbon::today()->setHour(9)]);
        Order::factory()->create(['total' => 4000, 'subtotal' => 4000, 'created_at' => Carbon::today()->setHour(18)]);
        Order::factory()->create(['total' => 9000, 'subtotal' => 9000, 'status' => Order::STATUS_CANCELLED]);

        $today = collect($this->service->salesByDay(7))->last();

        $this->assertSame(2, $today['orders']);
        $this->assertSame(7000, $today['revenue']);
    }

    public function test_low_stock_respects_threshold_and_ordering(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id, 'stock_quantity' => 11]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'stock_quantity' => 8, 'label' => 'B']);
        ProductVariant::factory()->create(['product_id' => $product->id, 'stock_quantity' => 3, 'label' => 'A']);

        $this->assertSame(['A', 'B'], array_column($this->service->lowStock(), 'variant_label'));
    }

    public function test_summary_totals_match_the_sales_window(): void
    {
        Order::factory()->create(['total' => 2500, 'subtotal' => 2500]);

        $summary = $this->service->summary(7);

        $this->assertSame(7, $summary['days']);
        $this->assertSame(2500, $summary['revenue_total']);
        $this->assertSame(1, $summary['orders_total']);
        $this->assertSame(1, $summary['pending_orders']);
    }
}
