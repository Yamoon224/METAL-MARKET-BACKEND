<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Services\CatalogService;

class CategoryController extends Controller
{
    public function __construct(private readonly CatalogService $catalogService) {}

    public function index()
    {
        return CategoryResource::collection($this->catalogService->activeCategories());
    }
}
