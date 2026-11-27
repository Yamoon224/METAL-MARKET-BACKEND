<?php

namespace App\Modules\Content\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Content\Services\SiteSettingService;

class SettingController extends Controller
{
    public function __construct(private readonly SiteSettingService $settings) {}

    public function index()
    {
        return response()->json($this->settings->publicSettings());
    }
}
