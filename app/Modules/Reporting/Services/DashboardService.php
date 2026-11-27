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

    public const LOW_STOCK_THRESHOLD = 10;

    public const LOW_STOCK_LIMIT = 10;

    /**
     * @return array<string, mixed>
     */
    public function summary(int $days = self::DEFAULT_DAYS): array
    {
        $sales = $this->salesByDay($days);

        return [
            'pending_orders' => Order::where('status', Order::STATUS_PENDING)->count(),
            'new_quotes' => QuoteRequest::where('status', QuoteRequest::STATUS_NEW)->count(),
            'products_count' => Product::count(),
            'categories_count' => Category::count(),
            'low_stock' => $this->lowStock(),
            'sales_by_day' => $sales,
            'revenue_total' => array_sum(array_column($sales, 'revenue')),
            'orders_total' => array_sum(array_column($sales, 'orders')),
            'days' => $days,
        ];
    }

    /**
     * @return array<int, array{variant_id: int, product_name: string, variant_label: string, stock_quantity: int}>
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
        $start = Carbon::today()->subDays($days - 1);

        $buckets = [];
        for ($i = 0; $i < $days; $i++) {
            $buckets[$start->copy()->addDays($i)->toDateString()] = ['orders' => 0, 'revenue' => 0];
        }

        Order::query()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->where('created_at', '>=', $start)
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
