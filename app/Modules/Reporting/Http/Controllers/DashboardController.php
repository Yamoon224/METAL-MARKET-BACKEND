<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reporting\Http\Requests\DashboardRequest;
use App\Modules\Reporting\Services\DashboardService;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function __invoke(DashboardRequest $request)
    {
        $days = $request->integer('days', DashboardService::DEFAULT_DAYS);

        return response()->json(['data' => $this->dashboardService->summary($days)]);
    }
}
