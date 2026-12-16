<?php

namespace Tests\Feature;

use Tests\TestCase;

class PulseAppInstallTest extends TestCase
{
    public function test_public_manifest_opens_the_login(): void
    {
        $response = $this->get('/pulse/manifest.webmanifest');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/manifest+json');
        $manifest = $response->json();
        $this->assertSame('/pulse', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('Reputalis', $manifest['name']);
        $this->assertNotEmpty($manifest['icons']);
    }

    public function test_public_service_worker_is_installable(): void
    {
        $response = $this->get('/pulse/sw');

        $response->assertOk();
        $this->assertNull($response->headers->get('Set-Cookie'));
        $this->assertStringContainsString('javascript', (string) $response->headers->get('Content-Type'));
        $response->assertSee('fetch', false);
        $response->assertSee('install', false);
        $response->assertSee("addEventListener('push'", false);
        $response->assertDontSee("addEventListener('fetch'", false);
    }

    public function test_landing_links_the_manifest_and_offers_access(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('/pulse/manifest.webmanifest', false)
            ->assertSee('Tu reputación se construye cada día.', false)
            ->assertSee('>Acceder<', false)
            ->assertSee('/login', false)
            ->assertDontSee('/admin/login', false)
            ->assertDontSee('>Descargar<', false);

        $this->get('/pulse')
            ->assertOk()
            ->assertSee('/pulse/manifest.webmanifest', false)
            ->assertSee('instalar', false);
    }
}
