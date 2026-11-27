<?php

namespace App\Modules\Promotions\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FlashSale;
use App\Modules\Promotions\Http\Requests\StoreFlashSaleRequest;
use App\Modules\Promotions\Http\Requests\UpdateFlashSaleRequest;
use App\Modules\Promotions\Http\Resources\FlashSaleResource;
use App\Modules\Promotions\Services\FlashSaleManagementService;

class FlashSaleController extends Controller
{
    public function __construct(private readonly FlashSaleManagementService $flashSaleManagementService) {}

    public function index()
    {
        return FlashSaleResource::collection($this->flashSaleManagementService->paginate());
    }

    public function store(StoreFlashSaleRequest $request)
    {
        $flashSale = $this->flashSaleManagementService->create($request->validated());

        return (new FlashSaleResource($flashSale))->response()->setStatusCode(201);
    }

    public function update(UpdateFlashSaleRequest $request, FlashSale $flashSale)
    {
        $flashSale = $this->flashSaleManagementService->update($flashSale, $request->validated());

        return new FlashSaleResource($flashSale);
    }

    public function destroy(FlashSale $flashSale)
    {
        $this->flashSaleManagementService->delete($flashSale);

        return response()->noContent();
    }
}
