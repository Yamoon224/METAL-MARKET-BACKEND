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
                ['label' => 'Ø10 — barre 12 m', 'sku' => 'FER-10', 'unit' => 'barre', 'price' => 5000, 'stock_quantity' => 50],
                ['label' => 'Ø12 — barre 12 m', 'sku' => 'FER-12', 'unit' => 'barre', 'price' => 7000, 'stock_quantity' => 30],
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
}
