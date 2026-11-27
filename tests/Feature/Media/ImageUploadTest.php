<?php

namespace Tests\Feature\Media;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_admin_can_upload_an_image(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        $response = $this->postJson('/api/admin/media/images', [
            'image' => UploadedFile::fake()->image('fer.jpg'),
        ]);

        $response->assertCreated()->assertJsonStructure(['path', 'url']);
        Storage::disk('public')->assertExists($response->json('path'));
        $this->assertStringStartsWith('http', $response->json('url'));
    }

    public function test_stored_filename_is_randomized(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        $path = $this->postJson('/api/admin/media/images', [
            'image' => UploadedFile::fake()->image('original-name.png'),
        ])->assertCreated()->json('path');

        $this->assertStringStartsWith('images/', $path);
        $this->assertStringNotContainsString('original-name', $path);
    }

    public function test_non_image_mime_is_rejected(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        $this->postJson('/api/admin/media/images', [
            'image' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');
    }

    public function test_oversized_image_is_rejected(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        $this->postJson('/api/admin/media/images', [
            'image' => UploadedFile::fake()->image('big.jpg')->size(5000),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');
    }

    public function test_guest_cannot_upload(): void
    {
        $this->postJson('/api/admin/media/images', [
            'image' => UploadedFile::fake()->image('fer.jpg'),
        ])->assertUnauthorized();
    }
}
