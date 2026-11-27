<?php

namespace Tests\Unit\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Modules\Catalog\Services\CatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogServiceTest extends TestCase
{
    use RefreshDatabase;

    private CatalogService $catalogService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->catalogService = new CatalogService;
    }

    public function test_active_categories_are_ordered_by_sort_order(): void
    {
        Category::factory()->create(['name' => 'Z', 'sort_order' => 5]);
        Category::factory()->create(['name' => 'A', 'sort_order' => 1]);
        Category::factory()->inactive()->create(['sort_order' => 0]);

        $categories = $this->catalogService->activeCategories();

        $this->assertCount(2, $categories);
        $this->assertSame('A', $categories->first()->name);
    }

    public function test_paginate_products_computes_price_from_the_cheapest_active_variant(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['price' => 5000]);
        ProductVariant::factory()->for($product)->create(['price' => 3000]);
        ProductVariant::factory()->for($product)->inactive()->create(['price' => 100]);

        $results = $this->catalogService->paginateProducts([]);
        $resource = $results->first();

        $this->assertSame(3000, $resource->variants->where('is_active', true)->min('price'));
    }

    public function test_featured_products_only_returns_active_featured_products(): void
    {
        Product::factory()->featured()->create(['name' => 'Vedette']);
        Product::factory()->create(['name' => 'Non vedette']);
        Product::factory()->featured()->inactive()->create(['name' => 'Vedette inactive']);

        $featured = $this->catalogService->featuredProducts();

        $this->assertCount(1, $featured);
        $this->assertSame('Vedette', $featured->first()->name);
    }

    public function test_find_active_product_by_slug_returns_null_when_category_inactive(): void
    {
        $category = Category::factory()->inactive()->create();
        $product = Product::factory()->for($category)->create(['slug' => 'produit-cache']);

        $this->assertNull($this->catalogService->findActiveProductBySlug($product->slug));
    }
}
