<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Modules\Catalog\Http\Requests\StoreCategoryRequest;
use App\Modules\Catalog\Http\Requests\UpdateCategoryRequest;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Services\CategoryManagementService;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryManagementService $categoryManagementService) {}

    public function index()
    {
        return CategoryResource::collection($this->categoryManagementService->all());
    }

    public function store(StoreCategoryRequest $request)
    {
        $category = $this->categoryManagementService->create($request->validated());

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function update(UpdateCategoryRequest $request, Category $category)
    {
        $category = $this->categoryManagementService->update($category, $request->validated());

        return new CategoryResource($category);
    }

    public function destroy(Category $category)
    {
        $this->categoryManagementService->delete($category);

        return response()->noContent();
    }
}
