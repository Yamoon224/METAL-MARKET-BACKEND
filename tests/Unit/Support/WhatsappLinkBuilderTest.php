<?php

namespace Tests\Unit\Support;

use App\Models\SiteSetting;
use App\Support\WhatsappLinkBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsappLinkBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_a_wame_link_with_cleaned_number_and_encoded_message(): void
    {
        SiteSetting::factory()->create(['key' => 'whatsapp_number', 'value' => '+225 07 07 20 97 79']);

        $link = app(WhatsappLinkBuilder::class)->build('Bonjour, commande CMD-1 : 2x Fer à béton Ø12');

        $this->assertStringStartsWith('https://wa.me/2250707209779?text=', $link);
        $this->assertStringContainsString(rawurlencode('Fer à béton'), $link);
    }
}
