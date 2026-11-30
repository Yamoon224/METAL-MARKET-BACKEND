<?php

namespace App\Modules\Orders\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Modules\Promotions\Services\FlashSaleService;
use App\Support\WhatsappLinkBuilder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private readonly FlashSaleService $flashSaleService,
        private readonly WhatsappLinkBuilder $whatsappLinkBuilder,
    ) {}

    /**
     * @param  array<string, mixed>  $customerData
     * @param  array<int, array{product_variant_id: string, quantity: int}>  $cartItems
     */
    public function createFromCart(array $customerData, array $cartItems): Order
    {
        return DB::transaction(function () use ($customerData, $cartItems) {
            $order = Order::create([
                ...$customerData,
                'reference' => $this->uniqueReference(),
                'status' => Order::STATUS_PENDING,
                'payment_method' => 'cash_on_delivery',
                'subtotal' => 0,
                'total' => 0,
            ]);

            $total = 0;

            foreach ($cartItems as $cartItem) {
                $variant = ProductVariant::query()
                    ->whereKey($cartItem['product_variant_id'])
                    ->lockForUpdate()
                    ->with('product')
                    ->firstOrFail();

                if (! $variant->is_active || $variant->stock_quantity < $cartItem['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => ["Stock insuffisant pour {$variant->label}."],
                    ]);
                }

                $unitPrice = $this->flashSaleService->effectivePrice($variant);
                $lineTotal = $unitPrice * $cartItem['quantity'];

                $order->items()->create([
                    'product_variant_id' => $variant->id,
                    'product_name_snapshot' => $variant->product?->name ?? '',
                    'variant_label_snapshot' => $variant->label,
                    'unit_price' => $unitPrice,
                    'quantity' => $cartItem['quantity'],
                    'line_total' => $lineTotal,
                ]);

                $variant->decrement('stock_quantity', $cartItem['quantity']);

                $total += $lineTotal;
            }

            $order->update(['subtotal' => $total, 'total' => $total]);

            return $order->load('items');
        });
    }

    public function buildWhatsappLink(Order $order): string
    {
        $lines = [
            "Nouvelle commande {$order->reference}",
            '',
        ];

        foreach ($order->items as $item) {
            $lines[] = "- {$item->quantity}x {$item->variant_label_snapshot} ({$item->product_name_snapshot}) : {$item->line_total} FCFA";
        }

        $lines[] = '';
        $lines[] = "Total : {$order->total} FCFA";
        $lines[] = '';
        $lines[] = "Client : {$order->customer_name} ({$order->customer_phone})";
        $lines[] = "Livraison : {$order->delivery_address}";

        return $this->whatsappLinkBuilder->build(implode("\n", $lines));
    }

    public function updateStatus(Order $order, string $status): Order
    {
        if (! in_array($status, [
            Order::STATUS_PENDING,
            Order::STATUS_CONFIRMED,
            Order::STATUS_DELIVERED,
            Order::STATUS_CANCELLED,
        ], true)) {
            throw new InvalidArgumentException("Statut de commande invalide : {$status}.");
        }

        $order->update(['status' => $status]);

        return $order;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateForAdmin(array $filters): LengthAwarePaginator
    {
        return Order::query()
            ->with('items')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(20);
    }

    public function findByReferenceAndPhone(string $reference, string $phone): ?Order
    {
        $order = Order::query()->with('items')->where('reference', $reference)->first();

        if (! $order || ! $this->phonesMatch($order->customer_phone, $phone)) {
            return null;
        }

        return $order;
    }

    private function phonesMatch(string $first, string $second): bool
    {
        $lastDigits = fn (string $phone): string => substr(preg_replace('/\D/', '', $phone), -8);

        $expected = $lastDigits($first);

        return $expected !== '' && hash_equals($expected, $lastDigits($second));
    }

    private function uniqueReference(): string
    {
        do {
            $reference = 'CMD-'.Str::upper(Str::random(8));
        } while (Order::where('reference', $reference)->exists());

        return $reference;
    }
}
