<?php

namespace App\Modules\Promotions\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Modules\Promotions\Http\Requests\StoreBannerRequest;
use App\Modules\Promotions\Http\Requests\UpdateBannerRequest;
use App\Modules\Promotions\Http\Resources\BannerResource;
use App\Modules\Promotions\Services\BannerManagementService;

class BannerController extends Controller
{
    public function __construct(private readonly BannerManagementService $bannerManagementService) {}

    public function index()
    {
        return BannerResource::collection($this->bannerManagementService->all());
    }

    public function store(StoreBannerRequest $request)
    {
        $banner = $this->bannerManagementService->create($request->validated());

        return (new BannerResource($banner))->response()->setStatusCode(201);
    }

    public function update(UpdateBannerRequest $request, Banner $banner)
    {
        $banner = $this->bannerManagementService->update($banner, $request->validated());

        return new BannerResource($banner);
    }

    public function destroy(Banner $banner)
    {
        $this->bannerManagementService->delete($banner);

        return response()->noContent();
    }
}
