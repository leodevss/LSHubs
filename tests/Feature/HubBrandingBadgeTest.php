<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HubBrandingBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_tenant_shows_the_lshubs_badge_linking_to_the_website(): void
    {
        $tenant = Tenant::factory()->create(['plan_tier' => 'standard', 'subdomain' => 'padraobadge']);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('Feito com');
        $response->assertSee('LSHubs');
        $response->assertSee('href="https://ardesk.test"', false);
        $response->assertDontSee('/criar-conta', false);
    }

    public function test_luxe_hub_badge_goes_to_the_website_and_story_is_shown_in_full(): void
    {
        $story = "Somos uma empresa familiar de São João Batista.\nCuidamos de cada instalação com capricho, do orçamento até a manutenção, porque o cliente satisfeito volta e indica. Atendemos casas, comércios e escritórios em toda a região com pontualidade.";
        $tenant = Tenant::factory()->create(['plan_tier' => 'standard', 'subdomain' => 'luxebadge', 'hub_assistant_enabled' => true, 'hub_about' => $story]);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('href="https://ardesk.test"', false);
        $response->assertDontSee('/criar-conta', false);
        $response->assertSee('whitespace-pre-line', false);
        $response->assertSee('com pontualidade.');
        $response->assertDontSee('line-clamp-6', false);
    }

    public function test_premium_tenant_does_not_show_the_badge(): void
    {
        $tenant = Tenant::factory()->create(['plan_tier' => 'premium', 'subdomain' => 'premiumbadge']);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertDontSee('Feito com');
    }
}
