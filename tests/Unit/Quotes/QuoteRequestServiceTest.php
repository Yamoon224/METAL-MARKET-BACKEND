<?php

namespace Tests\Unit\Quotes;

use App\Models\QuoteRequest;
use App\Models\SiteSetting;
use App\Modules\Quotes\Services\QuoteRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class QuoteRequestServiceTest extends TestCase
{
    use RefreshDatabase;

    private QuoteRequestService $service;

    protected function setUp(): void
    {
        parent::setUp();

        SiteSetting::factory()->create(['key' => 'whatsapp_number', 'value' => '2250700000000']);
        $this->service = app(QuoteRequestService::class);
    }

    public function test_create_generates_a_unique_reference_and_new_status(): void
    {
        $quoteRequest = $this->service->create([
            'customer_name' => 'Awa Traoré',
            'customer_phone' => '0101010101',
            'project_description' => 'Rénovation villa',
        ]);

        $this->assertStringStartsWith('DEV-', $quoteRequest->reference);
        $this->assertSame(QuoteRequest::STATUS_NEW, $quoteRequest->status);

        $second = $this->service->create([
            'customer_name' => 'Awa Traoré',
            'customer_phone' => '0101010101',
            'project_description' => 'Autre projet',
        ]);

        $this->assertNotSame($quoteRequest->reference, $second->reference);
    }

    public function test_update_status_rejects_invalid_value(): void
    {
        $quoteRequest = QuoteRequest::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        $this->service->updateStatus($quoteRequest, 'not-a-real-status');
    }

    public function test_build_whatsapp_link_contains_reference_and_is_encoded(): void
    {
        $quoteRequest = QuoteRequest::factory()->create([
            'reference' => 'DEV-TESTREF',
            'project_description' => 'Entrepôt métallique',
        ]);

        $link = $this->service->buildWhatsappLink($quoteRequest);

        $this->assertStringStartsWith('https://wa.me/2250700000000?text=', $link);
        $this->assertStringContainsString('DEV-TESTREF', $link);
        $this->assertStringContainsString(rawurlencode('Entrepôt'), $link);
    }
}
