<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingLandingRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_without_errors(): void
    {
        $host = config('ardesk.base_domain');

        $response = $this->get("http://{$host}/");

        $response->assertOk();
        $response->assertSee('LSHubs');
        $response->assertSee('Seu negócio no automático.');
        $response->assertSee('id="clientes"', false);
        $response->assertSee('img/demo/hub-v2.webp');
        $response->assertDontSee('img/demo/whatsapp.webp');
        $response->assertDontSee('lp-phone');
        // Página enxuta: o foco é conversar com o Léo e ver o vídeo.
        $response->assertSee('id="video"', false);
        $response->assertDontSee('O Léo avisa sozinho. Do jeito certo.');

        // The demos grid was trimmed down to just the one real customer --
        // the fixture/demo tenants (Salão Bella, Empório Aroma, Loca Fácil)
        // should no longer appear anywhere on the page.
        $response->assertDontSee('Salão Bella');
        $response->assertDontSee('Empório Aroma');
        $response->assertDontSee('Loca Fácil');
    }
}
