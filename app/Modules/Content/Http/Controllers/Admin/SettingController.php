<?php

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Content\Http\Requests\UpdateSettingsRequest;
use App\Modules\Content\Services\SiteSettingService;

class SettingController extends Controller
{
    public function __construct(private readonly SiteSettingService $settings) {}

    public function index()
    {
        return response()->json($this->settings->allSettings());
    }

    public function update(UpdateSettingsRequest $request)
    {
        return response()->json($this->settings->updateMany($request->validated('settings')));
    }
}
