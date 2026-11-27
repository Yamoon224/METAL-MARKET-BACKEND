<?php

namespace Tests\Unit\Content;

use App\Models\SiteSetting;
use App\Modules\Content\Services\SiteSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingServiceTest extends TestCase
{
    use RefreshDatabase;

    private SiteSettingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new SiteSettingService;
    }

    public function test_get_returns_default_when_key_missing(): void
    {
        $this->assertSame('fallback', $this->service->get('missing_key', 'fallback'));
    }

    public function test_public_settings_excludes_private_ones(): void
    {
        SiteSetting::factory()->create(['key' => 'a', 'value' => '1', 'is_public' => true]);
        SiteSetting::factory()->create(['key' => 'b', 'value' => '2', 'is_public' => false]);

        $public = $this->service->publicSettings();

        $this->assertTrue($public->has('a'));
        $this->assertFalse($public->has('b'));
    }

    public function test_update_many_creates_or_updates_values(): void
    {
        SiteSetting::factory()->create(['key' => 'phone', 'value' => 'old']);

        $result = $this->service->updateMany(['phone' => 'new', 'whatsapp_number' => '225000']);

        $this->assertSame('new', $result->get('phone'));
        $this->assertSame('225000', $result->get('whatsapp_number'));
    }
}
