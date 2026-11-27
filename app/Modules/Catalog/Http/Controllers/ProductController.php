<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Resources\ProductResource;
use App\Modules\Catalog\Services\CatalogService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private readonly CatalogService $catalogService) {}

    public function index(Request $request)
    {
        $filters = $request->only(['category', 'q', 'sort']);
        $filters['on_sale'] = $request->boolean('on_sale');

        $products = $this->catalogService->paginateProducts($filters);

        return ProductResource::collection($products);
    }

    public function show(string $slug)
    {
        $product = $this->catalogService->findActiveProductBySlug($slug);

        abort_if(! $product, 404);

        return new ProductResource($product);
    }

    public function bestSellers()
    {
        return ProductResource::collection($this->catalogService->featuredProducts());
    }
}
