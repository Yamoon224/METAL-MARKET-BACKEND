<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\QuoteRequest;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class UuidPrimaryKeysTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_every_business_model_gets_a_uuid_primary_key(): void
    {
        $models = [
            Banner::factory()->create(),
            Category::factory()->create(),
            FlashSale::factory()->create(),
            FlashSaleItem::factory()->create(),
            Invoice::factory()->create(),
            Order::factory()->create(),
            OrderItem::factory()->create(),
            Product::factory()->create(),
            ProductVariant::factory()->create(),
            QuoteRequest::factory()->create(),
            SiteSetting::factory()->create(),
            User::factory()->create(),
        ];

        foreach ($models as $model) {
            $this->assertTrue(Str::isUuid($model->getKey()), $model::class.' n’a pas de clé primaire UUID.');
        }
    }

    public function test_foreign_keys_are_uuids_too(): void
    {
        $variant = ProductVariant::factory()->create();

        $this->assertTrue(Str::isUuid($variant->product_id));
        $this->assertTrue(Str::isUuid($variant->product->category_id));
    }

    public function test_the_api_exposes_uuid_ids_and_resolves_them_in_routes(): void
    {
        $this->actingAsAdmin();
        $category = Category::factory()->create();

        $this->getJson('/api/admin/products')->assertOk();

        $created = $this->postJson('/api/admin/products', ['category_id' => $category->id, 'name' => 'Cornière'])
            ->assertCreated()
            ->json('data');

        $this->assertTrue(Str::isUuid($created['id']));
        $this->assertSame($category->id, $created['category']['id']);

        $this->putJson("/api/admin/products/{$created['id']}", ['name' => 'Cornière 40'])->assertOk();
        $this->deleteJson("/api/admin/products/{$created['id']}")->assertNoContent();
    }

    public function test_a_non_uuid_reference_is_rejected_by_validation(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/products', ['category_id' => 1, 'name' => 'Cornière'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_an_unknown_uuid_returns_404(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/orders/'.Str::uuid())->assertNotFound();
        $this->getJson('/api/admin/invoices/'.Str::uuid())->assertNotFound();
    }
}
