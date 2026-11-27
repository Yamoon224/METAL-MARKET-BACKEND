<?php

namespace App\Modules\Promotions\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Promotions\Http\Resources\FlashSaleResource;
use App\Modules\Promotions\Services\FlashSaleService;

class FlashSaleController extends Controller
{
    public function __construct(private readonly FlashSaleService $flashSaleService) {}

    public function active()
    {
        return FlashSaleResource::collection($this->flashSaleService->activeSales());
    }
}
