<?php

namespace Tests\Feature;

use App\Models\HubLink;
use App\Models\PortfolioItem;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioPublicPageTest extends TestCase
{
    use RefreshDatabase;

    private function tenant(): Tenant
    {
        $tenant = Tenant::factory()->create(['whatsapp_sender_number' => '48999998888', 'trial_ends_at' => now()->addDays(7)]);
        TenantContext::set($tenant);

        return $tenant;
    }

    public function test_long_texts_render_as_guides_with_price_table_and_checklist(): void
    {
        $tenant = $this->tenant();
        HubLink::create(['type' => 'portfolio', 'label' => 'Dúvidas ', 'description' => 'Aluguel, PMOC', 'enabled' => true, 'position' => 0]);
        PortfolioItem::create(['title' => 'Locação — Como Funciona', 'active' => true, 'position' => 0, 'description' => "Valores por capacidade:\n\n• 9.000 BTUs: R$ 149,90\n• 12.000 BTUs: R$ 189,90\n\nTaxa de adesão:\n\n• Cobrada para iniciar o contrato de locação, junto com a assinatura do contrato.\n• A primeira mensalidade só é cobrada 30 dias depois."]);
        PortfolioItem::create(['title' => 'Oculto', 'active' => false, 'position' => 1, 'description' => 'x']);

        $this->get("http://{$tenant->subdomain}.ardesk.test/portfolio")
            ->assertOk()
            ->assertSee('Dúvidas')
            ->assertSee('Aluguel, PMOC')
            ->assertSee('min de leitura')
            ->assertSeeInOrder(['9.000 BTUs', 'R$ 149,90'])
            ->assertSee('Tirar dúvida no WhatsApp')
            ->assertDontSee('Oculto');
    }

    public function test_short_items_render_as_a_gallery(): void
    {
        $tenant = $this->tenant();
        PortfolioItem::create(['title' => 'Instalação sala', 'active' => true, 'position' => 0, 'description' => 'Split 12 mil']);

        $this->get("http://{$tenant->subdomain}.ardesk.test/portfolio")
            ->assertOk()
            ->assertSee('Portfólio')
            ->assertSee('Quero um orçamento')
            ->assertDontSee('min de leitura');
    }

    public function test_admin_screens_render_and_save(): void
    {
        $tenant = $this->tenant();
        $admin = \App\Models\User::factory()->admin($tenant)->create();
        $item = PortfolioItem::create(['title' => 'PMOC', 'active' => true, 'position' => 0, 'description' => 'Texto antigo']);

        $this->actingAs($admin, 'admin')->get("http://{$tenant->subdomain}.ardesk.test/admin/portfolio")
            ->assertOk()->assertSee('PMOC')->assertSee('Publicado');

        \Livewire\Livewire::actingAs($admin, 'admin')
            ->test(\App\Livewire\Admin\Portfolio\Edit::class, ['item' => $item])
            ->assertSet('title', 'PMOC')
            ->assertSee('Como o texto vira página')
            ->set('description', "Quem precisa:\n• Escritórios")
            ->call('save')
            ->assertDispatched('saved');

        $this->assertSame("Quem precisa:\n• Escritórios", $item->fresh()->description);
    }
}
