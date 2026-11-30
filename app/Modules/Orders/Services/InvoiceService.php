<?php

namespace App\Modules\Orders\Services;

use App\Models\Invoice;
use App\Models\Order;
use App\Modules\Content\Services\SiteSettingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public const DEFAULT_PER_PAGE = 20;

    public const PER_PAGE_OPTIONS = [10, 20, 50];

    public const SELLER_NAME = 'Metal Market';

    public function __construct(private readonly SiteSettingService $settings) {}

    public function paginate(int $perPage = self::DEFAULT_PER_PAGE): LengthAwarePaginator
    {
        return Invoice::query()
            ->with('order')
            ->latest('issued_on')
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Issuer block printed at the top of an invoice, from the site settings.
     *
     * @return array{name: string, phone: string|null, address: string|null}
     */
    public function seller(): array
    {
        return [
            'name' => self::SELLER_NAME,
            'phone' => $this->settings->get('phone'),
            'address' => $this->settings->get('address'),
        ];
    }

    /**
     * Returns the order's invoice, creating it on the first call (idempotent).
     * Cancelled orders cannot be invoiced.
     *
     * @return array{0: Invoice, 1: bool} The invoice and whether it was just created
     */
    public function generateFor(Order $order): array
    {
        $existing = Invoice::where('order_id', $order->id)->first();

        if ($existing) {
            return [$existing, false];
        }

        if ($order->status === Order::STATUS_CANCELLED) {
            throw ValidationException::withMessages([
                'order' => ['Une commande annulée ne peut pas être facturée.'],
            ]);
        }

        $invoice = DB::transaction(function () use ($order) {
            $today = Carbon::today();

            return Invoice::create([
                'order_id' => $order->id,
                'number' => $this->nextNumber($today->year),
                'issued_on' => $today->toDateString(),
            ]);
        });

        return [$invoice, true];
    }

    /**
     * Sequential number per year: FA-2026-0001, FA-2026-0002…
     */
    private function nextNumber(int $year): string
    {
        $prefix = "FA-{$year}-";

        $last = Invoice::query()
            ->where('number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('number')
            ->value('number');

        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
