<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reporting\Http\Requests\DashboardRequest;
use App\Modules\Reporting\Services\DashboardService;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function __invoke(DashboardRequest $request)
    {
        $days = $request->integer('days', DashboardService::DEFAULT_DAYS);

        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : null;
        $to = $request->filled('to') ? Carbon::parse($request->input('to')) : null;

        return response()->json(['data' => $this->dashboardService->summary($days, $from, $to)]);
    }
}
