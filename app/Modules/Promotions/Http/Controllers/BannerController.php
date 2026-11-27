<?php

namespace App\Modules\Promotions\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Promotions\Http\Resources\BannerResource;
use App\Modules\Promotions\Services\BannerManagementService;

class BannerController extends Controller
{
    public function __construct(private readonly BannerManagementService $bannerManagementService) {}

    public function index()
    {
        return BannerResource::collection($this->bannerManagementService->active());
    }
}
