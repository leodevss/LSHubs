<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HubBrandingBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_tenant_shows_the_lshubs_badge_linking_to_signup(): void
    {
        $tenant = Tenant::factory()->create(['plan_tier' => 'standard', 'subdomain' => 'padraobadge']);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('Feito com');
        $response->assertSee('LSHubs');
        $response->assertSee('http://ardesk.test/criar-conta', false);
    }

    public function test_premium_tenant_does_not_show_the_badge(): void
    {
        $tenant = Tenant::factory()->create(['plan_tier' => 'premium', 'subdomain' => 'premiumbadge']);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertDontSee('Feito com');
    }
}
