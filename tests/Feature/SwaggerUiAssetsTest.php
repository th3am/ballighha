<?php

namespace Tests\Feature;

use Tests\TestCase;

class SwaggerUiAssetsTest extends TestCase
{
    public function test_documentation_uses_published_static_assets(): void
    {
        $assets = [
            'swagger-ui.css',
            'swagger-ui-bundle.js',
            'swagger-ui-standalone-preset.js',
            'favicon-32x32.png',
            'favicon-16x16.png',
        ];

        $response = $this->get('/api/documentation')->assertOk();

        foreach ($assets as $asset) {
            $this->assertFileExists(public_path('vendor/swagger-ui/'.$asset));
            $response->assertSee('vendor/swagger-ui/'.$asset.'?v=', false);
        }

        $response->assertDontSee('v=missing', false);
        $this->get('/docs')->assertOk()->assertJsonStructure(['paths']);
    }
}
