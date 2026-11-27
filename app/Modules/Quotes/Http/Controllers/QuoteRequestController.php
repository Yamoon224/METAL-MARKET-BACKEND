<?php

namespace App\Modules\Quotes\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Quotes\Http\Requests\StoreQuoteRequestRequest;
use App\Modules\Quotes\Http\Resources\QuoteRequestResource;
use App\Modules\Quotes\Services\QuoteRequestService;

class QuoteRequestController extends Controller
{
    public function __construct(private readonly QuoteRequestService $quoteRequestService) {}

    public function store(StoreQuoteRequestRequest $request)
    {
        $quoteRequest = $this->quoteRequestService->create($request->validated());

        return response()->json([
            'quote_request' => new QuoteRequestResource($quoteRequest),
            'whatsapp_link' => $this->quoteRequestService->buildWhatsappLink($quoteRequest),
        ], 201);
    }
}
