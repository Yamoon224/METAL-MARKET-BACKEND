<?php

namespace Tests\Feature\Promotions;

use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class BannerTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_public_listing_only_returns_active_banners_in_sort_order(): void
    {
        Banner::factory()->create(['title' => 'B', 'sort_order' => 2]);
        Banner::factory()->create(['title' => 'A', 'sort_order' => 1]);
        Banner::factory()->inactive()->create(['title' => 'Hidden']);

        $response = $this->getJson('/api/banners')->assertOk();

        $titles = collect($response->json('data'))->pluck('title');
        $this->assertSame(['A', 'B'], $titles->all());
    }

    public function test_guest_cannot_access_admin_banner_routes(): void
    {
        $this->getJson('/api/admin/banners')->assertUnauthorized();
    }

    public function test_non_admin_cannot_access_admin_banner_routes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/admin/banners')
            ->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_a_banner(): void
    {
        $this->actingAsAdmin();

        $created = $this->postJson('/api/admin/banners', [
            'title' => 'Jusqu\'à -15% sur le fer à béton',
            'discount_label' => '-15%',
        ])->assertCreated()->assertJsonPath('data.discount_label', '-15%');

        $bannerId = $created->json('data.id');

        $this->putJson("/api/admin/banners/{$bannerId}", ['title' => 'Titre modifié'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Titre modifié');

        $this->deleteJson("/api/admin/banners/{$bannerId}")->assertNoContent();

        $this->assertDatabaseMissing('banners', ['id' => $bannerId]);
    }
}
