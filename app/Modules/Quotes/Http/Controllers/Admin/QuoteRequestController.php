<?php

namespace App\Modules\Quotes\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuoteRequest;
use App\Modules\Quotes\Http\Requests\UpdateQuoteStatusRequest;
use App\Modules\Quotes\Http\Resources\QuoteRequestResource;
use App\Modules\Quotes\Services\QuoteRequestService;
use Illuminate\Http\Request;

class QuoteRequestController extends Controller
{
    public function __construct(private readonly QuoteRequestService $quoteRequestService) {}

    public function index(Request $request)
    {
        return QuoteRequestResource::collection(
            $this->quoteRequestService->paginateForAdmin($request->only('status'))
        );
    }

    public function show(QuoteRequest $quoteRequest)
    {
        return new QuoteRequestResource($quoteRequest);
    }

    public function updateStatus(UpdateQuoteStatusRequest $request, QuoteRequest $quoteRequest)
    {
        $quoteRequest = $this->quoteRequestService->updateStatus($quoteRequest, $request->string('status')->toString());

        return new QuoteRequestResource($quoteRequest);
    }
}
