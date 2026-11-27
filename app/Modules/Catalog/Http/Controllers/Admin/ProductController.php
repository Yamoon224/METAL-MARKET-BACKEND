<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Modules\Catalog\Http\Requests\StoreProductRequest;
use App\Modules\Catalog\Http\Requests\UpdateProductRequest;
use App\Modules\Catalog\Http\Resources\ProductResource;
use App\Modules\Catalog\Services\ProductManagementService;

class ProductController extends Controller
{
    public function __construct(private readonly ProductManagementService $productManagementService) {}

    public function index()
    {
        return ProductResource::collection($this->productManagementService->paginate());
    }

    public function store(StoreProductRequest $request)
    {
        $product = $this->productManagementService->create($request->validated());

        return (new ProductResource($product))->response()->setStatusCode(201);
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        $product = $this->productManagementService->update($product, $request->validated());

        return new ProductResource($product);
    }

    public function destroy(Product $product)
    {
        $this->productManagementService->delete($product);

        return response()->noContent();
    }
}
