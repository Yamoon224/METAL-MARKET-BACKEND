<?php

namespace Tests\Feature;

use Tests\TestCase;

class DocumentationTest extends TestCase
{
    public function test_home_page_presents_the_project(): void
    {
        $this->get('/')->assertOk()->assertSee('Metal Market')->assertSee('/docs');
    }

    public function test_docs_page_loads_swagger_ui(): void
    {
        $this->get('/docs')->assertOk()->assertSee('swagger-ui');
    }

    public function test_openapi_spec_describes_every_api_route(): void
    {
        $response = $this->getJson('/openapi.json')
            ->assertOk()
            ->assertJsonPath('info.title', 'Metal Market API');

        $normalize = fn (string $uri) => preg_replace('/\{[^}]+\}/', '{}', $uri);
        $documented = collect(array_keys($response->json('paths')))->map($normalize);

        $registered = collect(app('router')->getRoutes()->getRoutes())
            ->map(fn ($route) => $route->uri())
            ->filter(fn ($uri) => str_starts_with($uri, 'api/'))
            ->map(fn ($uri) => '/'.substr($uri, 4));

        foreach ($registered as $uri) {
            $this->assertTrue(
                $documented->contains($normalize($uri)),
                "Route {$uri} absente de la documentation OpenAPI."
            );
        }
    }
}
