<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_filter_products_by_category_slug(): void
    {
        $steel = Category::factory()->create(['slug' => 'fer-acier']);
        $roofing = Category::factory()->create(['slug' => 'toles-couverture']);

        Product::factory()->for($steel)->create(['name' => 'Fer à béton']);
        Product::factory()->for($roofing)->create(['name' => 'Tôle bac acier']);

        $response = $this->getJson('/api/products?category=fer-acier')->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Fer à béton', $response->json('data.0.name'));
    }

    public function test_can_search_products_by_name(): void
    {
        Product::factory()->create(['name' => 'Ciment Portland']);
        Product::factory()->create(['name' => 'Grillage soudé']);

        $response = $this->getJson('/api/products?q=Ciment')->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Ciment Portland', $response->json('data.0.name'));
    }

    public function test_can_sort_products_by_price_ascending_and_descending(): void
    {
        $cheap = Product::factory()->create(['name' => 'Produit pas cher']);
        ProductVariant::factory()->for($cheap)->create(['price' => 1000]);

        $expensive = Product::factory()->create(['name' => 'Produit cher']);
        ProductVariant::factory()->for($expensive)->create(['price' => 90000]);

        $ascending = $this->getJson('/api/products?sort=price_asc')->assertOk();
        $this->assertSame('Produit pas cher', $ascending->json('data.0.name'));

        $descending = $this->getJson('/api/products?sort=price_desc')->assertOk();
        $this->assertSame('Produit cher', $descending->json('data.0.name'));
    }

    public function test_on_sale_filter_only_returns_products_with_a_discounted_variant(): void
    {
        $onSale = Product::factory()->create(['name' => 'En promotion']);
        ProductVariant::factory()->for($onSale)->onSale()->create();

        $regular = Product::factory()->create(['name' => 'Prix normal']);
        ProductVariant::factory()->for($regular)->create();

        $response = $this->getJson('/api/products?on_sale=1')->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('En promotion', $response->json('data.0.name'));
    }

    public function test_show_returns_active_product_by_slug(): void
    {
        $product = Product::factory()->create(['slug' => 'fer-a-beton']);
        ProductVariant::factory()->for($product)->count(2)->create();

        $this->getJson('/api/products/fer-a-beton')
            ->assertOk()
            ->assertJsonPath('data.slug', 'fer-a-beton')
            ->assertJsonCount(2, 'data.variants');
    }

    public function test_show_returns_404_for_unknown_or_inactive_product(): void
    {
        $this->getJson('/api/products/does-not-exist')->assertNotFound();

        $inactive = Product::factory()->inactive()->create(['slug' => 'produit-inactif']);
        $this->getJson("/api/products/{$inactive->slug}")->assertNotFound();
    }
}
