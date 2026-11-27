<?php

namespace Tests\Feature\Content;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_public_endpoint_only_returns_public_settings(): void
    {
        SiteSetting::factory()->create(['key' => 'phone', 'value' => '0707209779', 'is_public' => true]);
        SiteSetting::factory()->create(['key' => 'internal_note', 'value' => 'secret', 'is_public' => false]);

        $response = $this->getJson('/api/settings/public');

        $response->assertOk()
            ->assertJsonPath('phone', '0707209779')
            ->assertJsonMissingPath('internal_note');
    }

    public function test_guest_cannot_access_admin_settings(): void
    {
        $this->getJson('/api/admin/settings')->assertUnauthorized();
    }

    public function test_admin_can_view_and_update_all_settings(): void
    {
        $this->actingAsAdmin();
        SiteSetting::factory()->create(['key' => 'whatsapp_number', 'value' => '225000000', 'is_public' => true]);

        $this->getJson('/api/admin/settings')
            ->assertOk()
            ->assertJsonPath('whatsapp_number', '225000000');

        $response = $this->putJson('/api/admin/settings', [
            'settings' => ['whatsapp_number' => '2250707209779'],
        ]);

        $response->assertOk()->assertJsonPath('whatsapp_number', '2250707209779');
        $this->assertSame('2250707209779', SiteSetting::where('key', 'whatsapp_number')->value('value'));
    }
}
