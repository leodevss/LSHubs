<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\Index as SettingsIndex;
use App\Livewire\Admin\WhatsAppSettings\Edit as WhatsAppEdit;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Central de Configurações + prévias do WhatsApp mostrando o texto real. */
class AdminSettingsHubTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $attrs = [], array $modules = []): User
    {
        config(['services.evolution.url' => null]);
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(5), 'name' => 'Barbearia Zeta', ...$attrs]);
        foreach ($modules as $m) {
            $tenant->modules()->create(['module_key' => $m]);
        }
        TenantContext::set($tenant->fresh());

        return User::factory()->admin($tenant)->create();
    }

    public function test_settings_hub_shows_each_area_with_its_status(): void
    {
        $admin = $this->admin([], ['invoicing']);

        Livewire::actingAs($admin, 'admin')->test(SettingsIndex::class)
            ->assertSee('Verificando...')
            ->call('load')
            ->assertSee('Desconectado')
            ->assertSee('Asaas')
            ->assertSee('Falta conectar')
            ->assertSee('Hub Essencial')
            ->assertSee('Teste grátis')
            ->assertSee('Faltam 4 dias')
            ->assertSee('Indique e ganhe');
    }

    public function test_asaas_card_is_hidden_without_invoicing(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin, 'admin')->test(SettingsIndex::class)
            ->assertDontSee('Falta conectar')
            ->assertSee('Hub Simples');
    }

    public function test_settings_route_and_sidebar_single_item(): void
    {
        $admin = $this->admin();
        $tenant = TenantContext::current();

        $this->actingAs($admin, 'admin')
            ->get('http://'.$tenant->subdomain.'.'.config('ardesk.base_domain').'/admin/configuracoes')
            ->assertOk()
            ->assertSee('Configurações')
            ->assertSee('Visão geral');
    }

    public function test_whatsapp_previews_fill_every_token(): void
    {
        $admin = $this->admin([], ['scheduling', 'invoicing']);
        config(['services.evolution.url' => 'http://evo.test', 'services.evolution.key' => 'k']);
        Http::fake(['*' => Http::response(['instance' => ['state' => 'close']])]);

        $test = Livewire::actingAs($admin, 'admin')->test(WhatsAppEdit::class);
        $c = $test->instance();

        foreach (['previewMessage', 'previewRescheduleMessage', 'previewInvoiceReminderMessage', 'previewInvoiceGeneratedMessage'] as $m) {
            $text = $c->{$m}();
            $this->assertDoesNotMatchRegularExpression('/\{[a-z]+\}/', $text, $m);
            $this->assertStringContainsString('Maria', $text, $m);
            $this->assertStringContainsString('Barbearia Zeta', $text, $m);
        }

        $test->set('appointmentConfirmationMessage', 'Oi {nome}, até {data}! — {empresa}');
        $this->assertStringStartsWith('Oi Maria, até ', $test->instance()->previewMessage());
        $this->assertNull(TenantContext::current()->fresh()->appointment_confirmation_message, 'prévia não salva');
    }
}
