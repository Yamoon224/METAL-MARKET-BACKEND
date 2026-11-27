<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_public_listing_only_returns_active_categories_in_sort_order(): void
    {
        Category::factory()->create(['name' => 'B', 'sort_order' => 2, 'is_active' => true]);
        Category::factory()->create(['name' => 'A', 'sort_order' => 1, 'is_active' => true]);
        Category::factory()->inactive()->create(['name' => 'Hidden']);

        $response = $this->getJson('/api/categories')->assertOk();

        $names = collect($response->json('data'))->pluck('name');
        $this->assertSame(['A', 'B'], $names->all());
    }

    public function test_public_listing_includes_count_of_active_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(2)->create(['category_id' => $category->id, 'is_active' => true]);
        Product::factory()->create(['category_id' => $category->id, 'is_active' => false]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('data.0.products_count', 2);
    }

    public function test_guest_cannot_access_admin_category_routes(): void
    {
        $this->getJson('/api/admin/categories')->assertUnauthorized();
    }

    public function test_non_admin_cannot_access_admin_category_routes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/admin/categories')
            ->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_a_category(): void
    {
        $this->actingAsAdmin();

        $created = $this->postJson('/api/admin/categories', ['name' => 'Fer & acier'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'fer-acier');

        $categoryId = $created->json('data.id');

        $this->putJson("/api/admin/categories/{$categoryId}", ['name' => 'Fer & acier renommé'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Fer & acier renommé');

        $this->deleteJson("/api/admin/categories/{$categoryId}")->assertNoContent();

        $this->assertDatabaseMissing('categories', ['id' => $categoryId]);
    }
}
