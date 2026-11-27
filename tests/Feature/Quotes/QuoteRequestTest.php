<?php

namespace Tests\Feature\Quotes;

use App\Models\QuoteRequest;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class QuoteRequestTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();

        SiteSetting::factory()->create(['key' => 'whatsapp_number', 'value' => '2250700000000']);
    }

    public function test_guest_can_submit_a_quote_request(): void
    {
        $response = $this->postJson('/api/quote-requests', [
            'customer_name' => 'Jean Kouassi',
            'customer_phone' => '0707070707',
            'project_description' => 'Construction d\'un entrepôt de 500m2',
            'desired_items' => 'Fer à béton, tôles',
        ]);

        $response->assertCreated()
            ->assertJsonPath('quote_request.status', 'new')
            ->assertJsonPath('quote_request.customer_name', 'Jean Kouassi');

        $this->assertStringStartsWith('https://wa.me/', $response->json('whatsapp_link'));

        $this->assertDatabaseHas('quote_requests', [
            'customer_name' => 'Jean Kouassi',
            'status' => 'new',
        ]);
    }

    public function test_submission_requires_mandatory_fields(): void
    {
        $response = $this->postJson('/api/quote-requests', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_name', 'customer_phone', 'project_description']);
    }

    public function test_guest_cannot_access_admin_routes(): void
    {
        $quoteRequest = QuoteRequest::factory()->create();

        $this->getJson('/api/admin/quote-requests')->assertUnauthorized();
        $this->getJson("/api/admin/quote-requests/{$quoteRequest->id}")->assertUnauthorized();
        $this->patchJson("/api/admin/quote-requests/{$quoteRequest->id}/status", ['status' => 'contacted'])
            ->assertUnauthorized();
    }

    public function test_admin_can_list_filter_and_update_status(): void
    {
        $this->actingAsAdmin();

        QuoteRequest::factory()->create(['status' => 'new']);
        $contacted = QuoteRequest::factory()->create(['status' => 'contacted']);

        $this->getJson('/api/admin/quote-requests?status=contacted')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $contacted->id);

        $response = $this->patchJson("/api/admin/quote-requests/{$contacted->id}/status", ['status' => 'closed']);

        $response->assertOk()->assertJsonPath('data.status', 'closed');
        $this->assertDatabaseHas('quote_requests', ['id' => $contacted->id, 'status' => 'closed']);
    }

    public function test_status_update_rejects_invalid_value(): void
    {
        $this->actingAsAdmin();
        $quoteRequest = QuoteRequest::factory()->create();

        $this->patchJson("/api/admin/quote-requests/{$quoteRequest->id}/status", ['status' => 'bogus'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }
}
