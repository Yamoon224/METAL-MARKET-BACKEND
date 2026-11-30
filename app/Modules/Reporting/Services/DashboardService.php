<?php

namespace App\Modules\Reporting\Services;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\QuoteRequest;
use Illuminate\Support\Carbon;

class DashboardService
{
    public const ALLOWED_DAYS = [7, 30, 90];

    public const DEFAULT_DAYS = 30;

    /** Longest custom date range accepted (inclusive of both ends). */
    public const MAX_RANGE_DAYS = 366;

    public const LOW_STOCK_THRESHOLD = 10;

    public const LOW_STOCK_LIMIT = 10;

    /**
     * @return array<string, mixed>
     */
    public function summary(int $days = self::DEFAULT_DAYS, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $sales = $from !== null && $to !== null
            ? $this->salesBetween($from, $to)
            : $this->salesByDay($days);

        return [
            'pending_orders' => Order::where('status', Order::STATUS_PENDING)->count(),
            'new_quotes' => QuoteRequest::where('status', QuoteRequest::STATUS_NEW)->count(),
            'products_count' => Product::count(),
            'categories_count' => Category::count(),
            'low_stock' => $this->lowStock(),
            'sales_by_day' => $sales,
            'revenue_total' => array_sum(array_column($sales, 'revenue')),
            'orders_total' => array_sum(array_column($sales, 'orders')),
            'days' => count($sales),
            'from' => $sales[0]['date'] ?? null,
            'to' => $sales[count($sales) - 1]['date'] ?? null,
        ];
    }

    /**
     * @return array<int, array{variant_id: string, product_name: string, variant_label: string, stock_quantity: int}>
     */
    public function lowStock(): array
    {
        return ProductVariant::query()
            ->where('is_active', true)
            ->where('stock_quantity', '<=', self::LOW_STOCK_THRESHOLD)
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->with('product:id,name')
            ->orderBy('stock_quantity')
            ->orderBy('id')
            ->limit(self::LOW_STOCK_LIMIT)
            ->get()
            ->map(fn (ProductVariant $variant) => [
                'variant_id' => $variant->id,
                'product_name' => $variant->product->name,
                'variant_label' => $variant->label,
                'stock_quantity' => $variant->stock_quantity,
            ])
            ->all();
    }

    /**
     * @return array<int, array{date: string, orders: int, revenue: int}>
     */
    public function salesByDay(int $days): array
    {
        return $this->salesBetween(Carbon::today()->subDays($days - 1), Carbon::today());
    }

    /**
     * Daily orders and revenue from `$from` to `$to` (both inclusive), zero-filled, cancelled orders excluded.
     *
     * @return array<int, array{date: string, orders: int, revenue: int}>
     */
    public function salesBetween(Carbon $from, Carbon $to): array
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->endOfDay();

        $buckets = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $buckets[$day->toDateString()] = ['orders' => 0, 'revenue' => 0];
        }

        Order::query()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at', 'total'])
            ->each(function (Order $order) use (&$buckets) {
                $date = $order->created_at->toDateString();

                if (isset($buckets[$date])) {
                    $buckets[$date]['orders']++;
                    $buckets[$date]['revenue'] += $order->total;
                }
            });

        return collect($buckets)
            ->map(fn (array $bucket, string $date) => ['date' => $date, ...$bucket])
            ->values()
            ->all();
    }
}
