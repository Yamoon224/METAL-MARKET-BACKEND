<?php

namespace Tests\Feature\Promotions;

use App\Models\FlashSale;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class FlashSaleTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_public_active_endpoint_only_returns_currently_running_sales(): void
    {
        FlashSale::factory()->create(['name' => 'En cours']);
        FlashSale::factory()->past()->create(['name' => 'Passée']);
        FlashSale::factory()->upcoming()->create(['name' => 'À venir']);
        FlashSale::factory()->inactive()->create(['name' => 'Désactivée']);

        $response = $this->getJson('/api/flash-sales/active')->assertOk();

        $names = collect($response->json('data'))->pluck('name');
        $this->assertSame(['En cours'], $names->all());
    }

    public function test_guest_cannot_access_admin_flash_sale_routes(): void
    {
        $this->getJson('/api/admin/flash-sales')->assertUnauthorized();
    }

    public function test_non_admin_cannot_access_admin_flash_sale_routes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/admin/flash-sales')
            ->assertForbidden();
    }

    public function test_admin_can_create_a_flash_sale_with_nested_items(): void
    {
        $this->actingAsAdmin();
        $variant = ProductVariant::factory()->create(['price' => 10000]);

        $response = $this->postJson('/api/admin/flash-sales', [
            'name' => 'Vente de Noël',
            'starts_at' => now()->subHour()->toIso8601String(),
            'ends_at' => now()->addDay()->toIso8601String(),
            'items' => [
                ['product_variant_id' => $variant->id, 'sale_price' => 8000],
            ],
        ]);

        $response->assertCreated()->assertJsonCount(1, 'data.items');

        $this->assertDatabaseHas('flash_sale_items', [
            'product_variant_id' => $variant->id,
            'sale_price' => 8000,
        ]);
    }

    public function test_admin_can_update_a_flash_sale_and_sync_items(): void
    {
        $this->actingAsAdmin();
        $flashSale = FlashSale::factory()->create();
        $kept = $flashSale->items()->create([
            'product_variant_id' => ProductVariant::factory()->create()->id,
            'sale_price' => 1000,
        ]);
        $removed = $flashSale->items()->create([
            'product_variant_id' => ProductVariant::factory()->create()->id,
            'sale_price' => 2000,
        ]);
        $newVariant = ProductVariant::factory()->create();

        $response = $this->putJson("/api/admin/flash-sales/{$flashSale->id}", [
            'items' => [
                ['id' => $kept->id, 'product_variant_id' => $kept->product_variant_id, 'sale_price' => 1500],
                ['product_variant_id' => $newVariant->id, 'sale_price' => 3000],
            ],
        ]);

        $response->assertOk()->assertJsonCount(2, 'data.items');

        $this->assertDatabaseHas('flash_sale_items', ['id' => $kept->id, 'sale_price' => 1500]);
        $this->assertDatabaseMissing('flash_sale_items', ['id' => $removed->id]);
        $this->assertDatabaseHas('flash_sale_items', ['product_variant_id' => $newVariant->id, 'sale_price' => 3000]);
    }

    public function test_ends_at_must_be_after_starts_at(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/flash-sales', [
            'name' => 'Invalide',
            'starts_at' => now()->addDay()->toIso8601String(),
            'ends_at' => now()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors('ends_at');
    }

    public function test_admin_can_delete_a_flash_sale(): void
    {
        $this->actingAsAdmin();
        $flashSale = FlashSale::factory()->create();

        $this->deleteJson("/api/admin/flash-sales/{$flashSale->id}")->assertNoContent();

        $this->assertDatabaseMissing('flash_sales', ['id' => $flashSale->id]);
    }
}
