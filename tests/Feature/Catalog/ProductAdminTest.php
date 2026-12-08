<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class ProductAdminTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_admin_can_create_a_product_with_nested_variants(): void
    {
        $this->actingAsAdmin();
        $category = Category::factory()->create();

        $response = $this->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'name' => 'Fer à béton haute adhérence',
            'variants' => [
                ['label' => 'Ø10 - barre 12 m', 'sku' => 'FER-10', 'unit' => 'barre', 'price' => 5000, 'stock_quantity' => 50],
                ['label' => 'Ø12 - barre 12 m', 'sku' => 'FER-12', 'unit' => 'barre', 'price' => 7000, 'stock_quantity' => 30],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.slug', 'fer-a-beton-haute-adherence')
            ->assertJsonCount(2, 'data.variants');

        $this->assertDatabaseCount('product_variants', 2);
    }

    public function test_admin_can_update_product_and_sync_variants(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create();
        $kept = ProductVariant::factory()->for($product)->create(['sku' => 'KEEP-1']);
        ProductVariant::factory()->for($product)->create(['sku' => 'REMOVE-1']);

        $response = $this->putJson("/api/admin/products/{$product->id}", [
            'name' => $product->name,
            'variants' => [
                ['id' => $kept->id, 'label' => $kept->label, 'sku' => $kept->sku, 'unit' => $kept->unit, 'price' => 9999],
                ['label' => 'Nouvelle variante', 'sku' => 'NEW-1', 'unit' => 'pièce', 'price' => 1234],
            ],
        ]);

        $response->assertOk()->assertJsonCount(2, 'data.variants');

        $this->assertDatabaseHas('product_variants', ['id' => $kept->id, 'price' => 9999]);
        $this->assertDatabaseMissing('product_variants', ['sku' => 'REMOVE-1']);
        $this->assertDatabaseHas('product_variants', ['sku' => 'NEW-1']);
    }

    public function test_admin_can_delete_a_product(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create();

        $this->deleteJson("/api/admin/products/{$product->id}")->assertNoContent();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_validation_fails_for_missing_required_fields(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/products', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'name']);
    }

    public function test_non_admin_cannot_manage_products(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/admin/products/{$product->id}", ['name' => 'x'])
            ->assertForbidden();
    }

    public function test_blank_sku_and_slug_are_generated(): void
    {
        $this->actingAsAdmin();
        $category = Category::factory()->create();

        $response = $this->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'name' => 'Fer pointu',
            'slug' => '',
            'variants' => [
                ['label' => 'Barre 12 m', 'sku' => '', 'unit' => 'barre', 'price' => 5000],
                ['label' => 'Barre 6 m', 'unit' => 'barre', 'price' => 3000],
            ],
        ]);

        $response->assertCreated()->assertJsonPath('data.slug', 'fer-pointu');
        $skus = collect($response->json('data.variants'))->pluck('sku');
        $this->assertCount(2, $skus->unique());
        $this->assertStringStartsWith('FER-POINTU-BARRE-12-M-', $skus[0]);
    }

    public function test_product_gallery_is_stored_in_order_and_the_first_image_is_the_cover(): void
    {
        $this->actingAsAdmin();
        $category = Category::factory()->create();

        $response = $this->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'name' => 'Tôle ondulée',
            'images' => ['http://x/a.png', 'http://x/b.png', 'http://x/a.png', ' '],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.images', ['http://x/a.png', 'http://x/b.png'])
            ->assertJsonPath('data.image_path', 'http://x/a.png');
    }

    public function test_reordering_or_emptying_the_gallery_updates_the_cover(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['image_path' => 'http://x/a.png', 'images' => ['http://x/a.png', 'http://x/b.png']]);

        $this->putJson("/api/admin/products/{$product->id}", ['images' => ['http://x/b.png', 'http://x/a.png']])
            ->assertOk()
            ->assertJsonPath('data.image_path', 'http://x/b.png');

        $this->putJson("/api/admin/products/{$product->id}", ['images' => []])
            ->assertOk()
            ->assertJsonPath('data.images', [])
            ->assertJsonPath('data.image_path', null);
    }

    public function test_a_legacy_image_path_only_payload_becomes_a_one_image_gallery(): void
    {
        $this->actingAsAdmin();
        $category = Category::factory()->create();

        $this->postJson('/api/admin/products', ['category_id' => $category->id, 'name' => 'Cornière', 'image_path' => 'http://x/c.png'])
            ->assertCreated()
            ->assertJsonPath('data.images', ['http://x/c.png']);
    }

    public function test_gallery_is_limited_to_ten_images(): void
    {
        $this->actingAsAdmin();
        $category = Category::factory()->create();

        $this->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'name' => 'Trop de photos',
            'images' => array_map(fn ($i) => "http://x/{$i}.png", range(1, 11)),
        ])->assertUnprocessable()->assertJsonValidationErrors('images');
    }

    public function test_a_product_with_only_a_cover_image_exposes_it_as_gallery(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['image_path' => 'http://x/old.png', 'images' => null]);

        $this->getJson('/api/admin/products')->assertOk()->assertJsonPath('data.0.images', ['http://x/old.png']);
    }

    public function test_admin_list_honours_per_page_and_rejects_unsupported_sizes(): void
    {
        $this->actingAsAdmin();
        Product::factory()->count(15)->create();

        $this->getJson('/api/admin/products?per_page=12')
            ->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('meta.per_page', 12)
            ->assertJsonPath('meta.total', 15);

        $this->getJson('/api/admin/products?per_page=12&page=2')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/admin/products')->assertOk()->assertJsonCount(15, 'data')->assertJsonPath('meta.per_page', 20);
        $this->getJson('/api/admin/products?per_page=7')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    public function test_product_option_name_is_stored_and_exposed(): void
    {
        $this->actingAsAdmin();
        $category = Category::factory()->create();

        $this->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'name' => 'Paire Nike',
            'option_name' => 'Pointure',
            'variants' => [
                ['label' => '38', 'sku' => 'NK-38', 'unit' => 'paire', 'price' => 45000, 'stock_quantity' => 2],
                ['label' => '40', 'sku' => 'NK-40', 'unit' => 'paire', 'price' => 45000, 'stock_quantity' => 2],
            ],
        ])->assertCreated()->assertJsonPath('data.option_name', 'Pointure');

        $this->getJson('/api/products/paire-nike')->assertOk()
            ->assertJsonPath('data.option_name', 'Pointure')
            ->assertJsonCount(2, 'data.variants');
    }
}
