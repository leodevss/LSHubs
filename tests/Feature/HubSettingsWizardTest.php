<?php

namespace Tests\Feature;

use App\Livewire\Admin\HubSettings\Edit;
use App\Livewire\Admin\Services\Index;
use App\Models\HubLink;
use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HubSettingsWizardTest extends TestCase
{
    use RefreshDatabase;

    private function schedulingTenant(): Tenant
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'scheduling']);

        TenantContext::set($tenant);
        HubLink::create(['type' => 'scheduling', 'enabled' => true, 'position' => 0]);
        HubLink::create(['type' => 'client_area', 'enabled' => true, 'position' => 1]);

        return $tenant;
    }

    public function test_each_section_saves_on_its_own_and_persists(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $test = Livewire::actingAs($admin, 'admin')
            ->test(Edit::class);

        $test->set('tenantName', 'Salão Renovado')
            ->call('saveIdentity')
            ->assertDispatched('saved')
            ->assertHasNoErrors();

        $this->assertSame('Salão Renovado', $tenant->fresh()->name);

        $test->set('googleMapsUrl', '')
            ->set('whatsappNumber', '48999998888')
            ->call('saveContact')
            ->assertDispatched('saved')
            ->assertHasNoErrors();

        $this->assertSame('48999998888', $tenant->fresh()->whatsapp_sender_number);

        $test->call('saveLinks')->assertDispatched('saved');
    }

    public function test_built_in_link_label_and_description_are_editable_and_shown_on_public_hub(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $schedulingIndex = collect(Livewire::actingAs($admin, 'admin')
            ->test(Edit::class)
            ->get('links'))->search(fn ($link) => $link['type'] === 'scheduling');

        Livewire::actingAs($admin, 'admin')
            ->test(Edit::class)
            ->set("links.{$schedulingIndex}.label", 'Marque seu horário')
            ->set("links.{$schedulingIndex}.description", 'Corte, barba e sobrancelha')
            ->call('saveLinks');

        $link = HubLink::where('type', 'scheduling')->first();
        $this->assertSame('Marque seu horário', $link->label);
        $this->assertSame('Corte, barba e sobrancelha', $link->description);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");
        $response->assertOk();
        $response->assertSee('Marque seu horário');
        $response->assertSee('Corte, barba e sobrancelha');
        $response->assertDontSee('Nossos serviços');
    }

    public function test_custom_link_description_shows_directly_on_the_public_hub_without_needing_a_click(): void
    {
        // Bug real: a descrição de um botão personalizado só aparecia dentro
        // de um modal que exigia clicar no botão primeiro -- diferente de
        // todo outro tipo de botão, que mostra a descrição direto embaixo do
        // nome. Isso fazia a descrição parecer que "não apareceu".
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(Edit::class)
            ->set('newLabel', 'Nosso Instagram')
            ->set('newUrl', 'https://instagram.com/salaorenovado')
            ->set('newDescription', 'Fotos dos nossos trabalhos')
            ->call('addLink');

        $link = HubLink::where('type', 'custom')->first();
        $this->assertSame('Fotos dos nossos trabalhos', $link->description);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");
        $response->assertOk();
        // Aparece direto na página, sem precisar clicar em nada primeiro.
        $response->assertSee('Nosso Instagram');
        $response->assertSee('Fotos dos nossos trabalhos');
        $response->assertDontSee('showModal');
    }

    public function test_client_area_keeps_adaptive_description_when_left_blank(): void
    {
        $tenant = $this->schedulingTenant();

        // scheduling-only tenant (no invoicing) -> Portal\Hub's computed
        // fallback should be the scheduling-flavoured sentence, since the
        // lojista never typed a custom description for client_area.
        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('Veja seus agendamentos e seu histórico');
    }

    public function test_service_description_is_editable_and_shown_on_public_scheduling_page(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Professional::create([
            'name' => 'Ana',
            'working_hours' => Professional::defaultWorkingHours(),
            'active' => true,
            'position' => 1,
        ]);

        Livewire::actingAs($admin, 'admin')
            ->test(Index::class)
            ->set('newName', 'Corte de cabelo')
            ->set('newDescription', 'Lavagem, corte e finalização inclusos')
            ->set('newDuration', '30')
            ->call('addService');

        $service = Service::where('name', 'Corte de cabelo')->first();
        $this->assertSame('Lavagem, corte e finalização inclusos', $service->description);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/agendamento");
        $response->assertOk();
        $response->assertSee('Corte de cabelo');
        $response->assertSee('Lavagem, corte e finalização inclusos');
    }

    public function test_device_location_takes_priority_over_google_maps_url(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')
            ->test(Edit::class)
            ->set('googleMapsUrl', '')
            ->call('useDeviceLocation', -27.0123, -48.5678)
            ->assertSet('deviceLatitude', -27.0123)
            ->call('saveContact')
            ->assertDispatched('saved')
            ->assertHasNoErrors();

        $tenant->refresh();
        $this->assertSame(-27.0123, (float) $tenant->latitude);
        $this->assertSame(-48.5678, (float) $tenant->longitude);
    }

    public function test_location_permission_denied_shows_the_maps_link_fallback(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')
            ->test(Edit::class)
            ->call('locationPermissionWasDenied')
            ->assertSet('locationPermissionDenied', true)
            ->assertSet('deviceLatitude', null);
    }

    public function test_setting_a_position_number_reorders_the_link_list(): void
    {
        // Depois que o arraste (SortableJS) se mostrou pouco confiável perto
        // de campos clicáveis da linha, a reordenação virou um campo de
        // número (1 = primeiro) -- sem depender de gesto nenhum.
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        HubLink::create(['type' => 'address', 'enabled' => false, 'position' => 2]);

        $test = Livewire::actingAs($admin, 'admin')
            ->test(Edit::class);

        $links = $test->get('links');
        $addressId = collect($links)->firstWhere('type', 'address')['id'];

        // Starting order: scheduling(1º), client_area(2º), address(3º).
        // Digitar "1" no campo de posição do endereço deve trazê-lo pro topo.
        $test->call('setPosition', $addressId, '1')->call('saveLinks');

        $ordered = HubLink::query()->orderBy('position')->pluck('type')->all();
        $this->assertSame(['address', 'scheduling', 'client_area'], $ordered);
    }

    public function test_setting_a_position_beyond_the_list_clamps_to_the_last_slot(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $test = Livewire::actingAs($admin, 'admin')
            ->test(Edit::class);

        $links = $test->get('links');
        $schedulingId = collect($links)->firstWhere('type', 'scheduling')['id'];

        $test->call('setPosition', $schedulingId, '99')->call('saveLinks');

        $ordered = HubLink::query()->orderBy('position')->pluck('type')->all();
        $this->assertSame(['client_area', 'scheduling'], $ordered);
    }

    public function test_an_unsaved_label_edit_stays_on_its_own_row_after_reordering(): void
    {
        // Bug real relatado: editar um campo (título/descrição) e, sem
        // clicar em "Continuar" ainda, reordenar pelo campo de posição --
        // o texto editado tinha que continuar na MESMA linha, não vazar
        // pra linha vizinha por causa do reordenar mexer só no array em
        // memória sem persistir a edição primeiro.
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        HubLink::create(['type' => 'address', 'enabled' => false, 'position' => 2]);

        $test = Livewire::actingAs($admin, 'admin')
            ->test(Edit::class);

        $links = collect($test->get('links'));
        $schedulingIndex = $links->search(fn ($link) => $link['type'] === 'scheduling');
        $addressId = $links->firstWhere('type', 'address')['id'];

        // Edita o título do agendamento (índice 0) sem salvar ainda...
        $test->set("links.{$schedulingIndex}.label", 'Agendar Banho e Tosa');

        // ...e move o endereço (índice 2) pra primeiro lugar.
        $test->call('setPosition', $addressId, '1');

        $reloaded = collect($test->get('links'));
        $scheduling = $reloaded->firstWhere('type', 'scheduling');
        $address = $reloaded->firstWhere('type', 'address');

        $this->assertSame('Agendar Banho e Tosa', $scheduling['label']);
        $this->assertNotSame('Agendar Banho e Tosa', $address['label']);
    }

    public function test_identity_step_saves_hub_tagline_and_instagram_handle(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')
            ->test(Edit::class)
            ->set('tenantName', 'Salão Renovado')
            ->set('hubTagline', 'Agenda seu horário em 1 minuto')
            ->set('instagramHandle', '@salaorenovado')
            ->call('saveIdentity')
            ->assertHasNoErrors();

        $tenant->refresh();
        $this->assertSame('Agenda seu horário em 1 minuto', $tenant->hub_tagline);
        // The leading "@" typed by the lojista is stripped -- always stored bare.
        $this->assertSame('salaorenovado', $tenant->instagram_handle);
    }

    public function test_public_hub_page_shows_custom_tagline_and_instagram_handle(): void
    {
        $tenant = Tenant::factory()->create([
            'subdomain' => 'hubtagline',
            'hub_tagline' => 'Agenda seu horário em 1 minuto',
            'instagram_handle' => 'salaorenovado',
        ]);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('Agenda seu horário em 1 minuto');
        $response->assertSee('@salaorenovado');
        $response->assertDontSee('Como podemos te ajudar hoje?');
    }

    public function test_public_hub_page_falls_back_to_default_tagline_and_hides_instagram_when_unset(): void
    {
        $tenant = Tenant::factory()->create(['subdomain' => 'hubtaglinedefault']);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('Como podemos te ajudar hoje?');
    }

    public function test_instagram_can_be_shown_as_the_primary_name_instead_of_the_store_name(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')
            ->test(Edit::class)
            ->set('tenantName', 'Salão Renovado')
            ->set('instagramHandle', 'salaorenovado')
            ->set('instagramAsPrimaryName', true)
            ->call('saveIdentity')
            ->assertHasNoErrors();

        $tenant->refresh();
        $this->assertTrue($tenant->instagram_as_primary_name);
        $this->assertTrue($tenant->usesInstagramAsPrimaryName());

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");
        $response->assertOk();

        // The @handle takes the big heading slot; the store name moves down
        // as the smaller caption instead of disappearing entirely.
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<h1[^>]*>\s*@salaorenovado\s*<\/h1>/', $html);
        $response->assertSeeInOrder(['@salaorenovado', 'Salão Renovado']);
    }

    public function test_instagram_as_primary_name_is_forced_off_when_handle_is_cleared(): void
    {
        $tenant = $this->schedulingTenant();
        $tenant->update(['instagram_handle' => 'salaorenovado', 'instagram_as_primary_name' => true]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')
            ->test(Edit::class)
            ->set('tenantName', 'Salão Renovado')
            ->set('instagramHandle', '')
            ->call('saveIdentity')
            ->assertHasNoErrors();

        $tenant->refresh();
        $this->assertFalse($tenant->instagram_as_primary_name);
        $this->assertFalse($tenant->usesInstagramAsPrimaryName());

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");
        $response->assertOk();
        $response->assertSee('Salão Renovado');
    }

    public function test_store_name_can_be_hidden_entirely_when_instagram_is_primary(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')
            ->test(Edit::class)
            ->set('tenantName', 'Salão Renovado')
            ->set('instagramHandle', 'salaorenovado')
            ->set('instagramAsPrimaryName', true)
            ->set('instagramHideStoreName', true)
            ->call('saveIdentity')
            ->assertHasNoErrors();

        $tenant->refresh();
        $this->assertTrue($tenant->instagram_hide_store_name);
        $this->assertTrue($tenant->hidesStoreNameForInstagram());

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");
        $response->assertOk();

        // Only the @handle shows right after the avatar -- no secondary
        // caption with the store name in between the heading and the
        // tagline (the name can still appear elsewhere on the page, e.g.
        // the <title> tag and footer copyright -- this toggle only affects
        // the header block under the avatar).
        $html = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<h1[^>]*>\s*@salaorenovado\s*<\/h1>.*?Como podemos te ajudar hoje\?/s',
            $html
        );
        $this->assertDoesNotMatchRegularExpression('/<h1.*?Salão Renovado.*?Como podemos te ajudar hoje\?/s', $html);
    }

    public function test_hide_store_name_is_forced_off_when_instagram_is_not_primary(): void
    {
        $tenant = $this->schedulingTenant();
        $tenant->update([
            'instagram_handle' => 'salaorenovado',
            'instagram_as_primary_name' => true,
            'instagram_hide_store_name' => true,
        ]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        // Lojista desliga "usar Instagram como principal" -- esconder o nome
        // não pode continuar valendo escondido sem o toggle principal ligado.
        Livewire::actingAs($admin, 'admin')
            ->test(Edit::class)
            ->set('tenantName', 'Salão Renovado')
            ->set('instagramHandle', 'salaorenovado')
            ->set('instagramAsPrimaryName', false)
            ->call('saveIdentity')
            ->assertHasNoErrors();

        $tenant->refresh();
        $this->assertFalse($tenant->instagram_hide_store_name);
        $this->assertFalse($tenant->hidesStoreNameForInstagram());

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");
        $response->assertOk();
        $response->assertSee('Salão Renovado');
    }

    public function test_arrows_move_a_link_up_and_down(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $test = Livewire::actingAs($admin, 'admin')->test(Edit::class);
        $clientAreaId = collect($test->get('links'))->firstWhere('type', 'client_area')['id'];

        $test->call('moveLink', $clientAreaId, -1);
        $this->assertSame(['client_area', 'scheduling'], HubLink::query()->orderBy('position')->pluck('type')->all());

        $test->call('moveLink', $clientAreaId, 1);
        $this->assertSame(['scheduling', 'client_area'], HubLink::query()->orderBy('position')->pluck('type')->all());
    }

    public function test_settings_page_renders_the_live_preview(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $tenant->update(['hub_assistant_enabled' => true]);

        Livewire::actingAs($admin, 'admin')->test(Edit::class)
            ->set('hubSpecialties', 'Corte · Barba')
            ->assertSee('Prévia ao vivo')
            ->assertSee('Corte · Barba')
            ->assertSee('Como posso ajudar hoje?');
    }

    public function test_leo_drafts_the_specialties_line(): void
    {
        config(['assistente.gemini.key' => 'test-key']);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response([
            'candidates' => [['content' => ['parts' => [['text' => "\"Corte · Barba · Sobrancelha\"\n"]]]]],
        ])]);
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(Edit::class)
            ->call('leoWrite', 'hubSpecialties', 'write')
            ->assertSet('leoError', null)
            ->assertSet('hubSpecialties', 'Corte · Barba · Sobrancelha');
    }

    public function test_leo_can_rewrite_any_supported_field_but_not_others(): void
    {
        config(['assistente.gemini.key' => 'test-key']);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Agende sem fila']]]]],
        ])]);
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $test = Livewire::actingAs($admin, 'admin')->test(Edit::class)
            ->set('tenantName', 'Salão Renovado')
            ->call('leoWrite', 'links.0.description', 'custom', 'mais curto, falando de agendar')
            ->assertSet('links.0.description', 'Agende sem fila')
            ->assertDispatched('leo-wrote', field: 'links.0.description')
            // Campo fora da lista: ignorado (o nome do campo vem do navegador).
            ->call('leoWrite', 'tenantName', 'write')
            ->assertSet('tenantName', 'Salão Renovado');

        \Illuminate\Support\Facades\Http::assertSentCount(1);
    }

    public function test_website_is_saved_without_scheme_and_shown_as_a_pill_on_the_hub(): void
    {
        $tenant = $this->schedulingTenant();
        $tenant->update(['hub_assistant_enabled' => true]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')
            ->test(Edit::class)
            ->set('websiteUrl', 'www.minhaloja.com.br')
            ->call('saveContact')
            ->assertHasNoErrors();

        $this->assertSame('https://www.minhaloja.com.br', $tenant->refresh()->website_url);
        $this->assertSame('minhaloja.com.br', $tenant->websiteHost());

        $this->get("http://{$tenant->subdomain}.ardesk.test/")
            ->assertOk()
            ->assertSee('href="https://www.minhaloja.com.br"', false)
            ->assertSee('minhaloja.com.br');
    }

    public function test_invalid_website_is_rejected(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')
            ->test(Edit::class)
            ->set('websiteUrl', 'não é um site')
            ->call('saveContact')
            ->assertHasErrors('websiteUrl');
    }
}
