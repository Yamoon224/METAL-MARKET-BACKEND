<?php

namespace App\Modules\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use App\Modules\Orders\Http\Resources\InvoiceResource;
use App\Modules\Orders\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoiceService) {}

    public function index(Request $request)
    {
        $request->validate([
            'per_page' => ['nullable', 'integer', Rule::in(InvoiceService::PER_PAGE_OPTIONS)],
        ]);

        $perPage = $request->integer('per_page', InvoiceService::DEFAULT_PER_PAGE);

        return InvoiceResource::collection($this->invoiceService->paginate($perPage));
    }

    public function show(Invoice $invoice)
    {
        return (new InvoiceResource($invoice->load('order.items')))
            ->additional(['seller' => $this->invoiceService->seller()]);
    }

    /**
     * Generates the invoice of an order. Calling it again returns the existing invoice (200 instead of 201).
     */
    public function store(Order $order)
    {
        [$invoice, $created] = $this->invoiceService->generateFor($order);

        return (new InvoiceResource($invoice->load('order.items')))
            ->additional(['seller' => $this->invoiceService->seller()])
            ->response()
            ->setStatusCode($created ? 201 : 200);
    }
}
