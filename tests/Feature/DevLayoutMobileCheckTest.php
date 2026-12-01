<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevLayoutMobileCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_dev_layout_renders_the_mobile_offcanvas_markup(): void
    {
        $dev = User::factory()->dev()->create();
        $host = config('ardesk.dev_subdomain').'.'.config('ardesk.base_domain');

        $response = $this->actingAs($dev, 'dev')->get("http://{$host}/prospeccao");

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('sidebarOpen', $html);
        $this->assertStringContainsString('lg:hidden', $html);
        $this->assertStringContainsString('-translate-x-full', $html);
        $this->assertStringContainsString('lg:translate-x-0', $html);
        $this->assertStringContainsString('p-4 pb-28 sm:p-6', $html);
        // Instalável como app: manifest próprio do painel + atalhos de baixo no celular
        $this->assertStringContainsString('/painel.webmanifest', $html);
        $this->assertStringContainsString('Instalar como app', $html);
        $this->assertStringContainsString('aria-label="Atalhos"', $html);
    }
}
