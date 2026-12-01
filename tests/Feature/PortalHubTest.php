<?php

namespace Tests\Feature;

use App\Models\Professional;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cobre os dois acréscimos recentes no Hub público: o selo "Aberto agora" /
 * "Fechado agora" (só aparece quando dá pra responder de verdade) e o botão
 * de compartilhar.
 */
class PortalHubTest extends TestCase
{
    use RefreshDatabase;

    private function schedulingTenant(): Tenant
    {
        $tenant = Tenant::factory()->create();
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'scheduling']);

        return $tenant;
    }

    public function test_shows_open_now_when_a_professional_is_currently_within_working_hours(): void
    {
        $this->travelTo(now()->setTime(12, 0)); // perto da meia-noite o "1h antes/depois" virava o dia
        $tenant = $this->schedulingTenant();
        TenantContext::set($tenant);

        $dayKey = strtolower(now()->format('D'));
        Professional::create([
            'name' => 'Ana',
            'active' => true,
            'working_hours' => [$dayKey => [
                'open' => now()->subHour()->format('H:i'),
                'close' => now()->addHour()->format('H:i'),
                'break_start' => null,
                'break_end' => null,
            ]],
        ]);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('Aberto agora');
        $response->assertDontSee('Fechado agora');
    }

    public function test_shows_closed_now_when_no_professional_is_currently_working(): void
    {
        $tenant = $this->schedulingTenant();
        TenantContext::set($tenant);

        $dayKey = strtolower(now()->format('D'));
        Professional::create([
            'name' => 'Ana',
            'active' => true,
            'working_hours' => [$dayKey => [
                'open' => '00:00',
                'close' => '00:01',
                'break_start' => null,
                'break_end' => null,
            ]],
        ]);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('Fechado agora');
        $response->assertDontSee('Aberto agora');
    }

    public function test_shows_closed_now_when_professional_is_on_their_break(): void
    {
        $tenant = $this->schedulingTenant();
        TenantContext::set($tenant);

        $dayKey = strtolower(now()->format('D'));
        Professional::create([
            'name' => 'Ana',
            'active' => true,
            'working_hours' => [$dayKey => [
                'open' => now()->subHour()->format('H:i'),
                'close' => now()->addHour()->format('H:i'),
                'break_start' => now()->subMinutes(5)->format('H:i'),
                'break_end' => now()->addMinutes(5)->format('H:i'),
            ]],
        ]);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('Fechado agora');
    }

    public function test_hides_the_badge_entirely_when_scheduling_module_is_off(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertDontSee('Aberto agora');
        $response->assertDontSee('Fechado agora');
    }

    public function test_shows_closed_when_professional_has_hours_configured_but_not_for_today(): void
    {
        $tenant = $this->schedulingTenant();
        TenantContext::set($tenant);

        // Trabalha num outro dia da semana, não hoje (ex.: loja só abre
        // seg-sex, hoje é sábado) -- isso é uma resposta conhecida
        // ("fechado hoje"), o selo não pode simplesmente sumir.
        $otherDay = strtolower(now()->addDay()->format('D'));
        Professional::create([
            'name' => 'Ana',
            'active' => true,
            'working_hours' => [$otherDay => ['open' => '08:00', 'close' => '18:00', 'break_start' => null, 'break_end' => null]],
        ]);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('Fechado agora');
        $response->assertDontSee('Aberto agora');
    }

    public function test_hides_the_badge_when_no_professional_has_any_schedule_data_at_all(): void
    {
        $tenant = $this->schedulingTenant();
        TenantContext::set($tenant);

        Professional::create(['name' => 'Ana', 'active' => true, 'working_hours' => []]);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertDontSee('Aberto agora');
        $response->assertDontSee('Fechado agora');
    }

    public function test_share_button_is_present_on_the_public_hub(): void
    {
        $tenant = Tenant::factory()->create();

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('Compartilhar');
    }

    public function test_favicon_uses_the_tenant_logo_when_one_is_set(): void
    {
        $tenant = Tenant::factory()->create(['logo_path' => 'logos/example.png']);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('<link rel="icon" href="'.$tenant->logoUrl().'">', false);
    }

    public function test_favicon_link_is_omitted_when_tenant_has_no_logo(): void
    {
        $tenant = Tenant::factory()->create(['logo_path' => null]);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertDontSee('rel="icon"', false);
    }
}
