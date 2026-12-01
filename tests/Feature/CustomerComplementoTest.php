<?php

namespace Tests\Feature;

use App\Livewire\Admin\Customers\Create as CustomersCreate;
use App\Livewire\Admin\Customers\Show as CustomersShow;
use App\Livewire\Portal\Profile\Edit as ProfileEdit;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "Complemento" (apto, bloco, sala...) faltava em todo lugar que edita
 * endereço de cliente -- cobre os 3 formulários que ainda não tinham teste
 * nenhum: cadastro e edição no Admin, e o perfil self-service no Portal.
 */
class CustomerComplementoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_create_customer_saves_complemento(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(CustomersCreate::class)
            ->set('name', 'Maria Souza')
            ->set('cpf', '52998224725')
            ->set('addressLine', 'Rua das Flores')
            ->set('addressNumber', '123')
            ->set('complemento', 'Apto 302, Bloco B')
            ->call('save');

        $this->assertDatabaseHas('customers', [
            'name' => 'Maria Souza',
            'complemento' => 'Apto 302, Bloco B',
        ]);
    }

    public function test_admin_edit_customer_updates_complemento(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'João Lima', 'cpf' => '11144477735']);

        Livewire::actingAs($admin, 'admin')->test(CustomersShow::class, ['customer' => $customer])
            ->assertSet('complemento', '')
            ->set('complemento', 'Casa dos fundos')
            ->call('saveAddress');

        $this->assertSame('Casa dos fundos', $customer->fresh()->complemento);
    }

    public function test_portal_profile_edit_saves_and_clears_complemento(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Ana Paula', 'cpf' => '93541134780', 'complemento' => 'Antigo']);

        Livewire::actingAs($customer, 'portal')->test(ProfileEdit::class)
            ->assertSet('complemento', 'Antigo')
            ->set('complemento', 'Fundos, casa 2')
            ->call('save');

        $this->assertSame('Fundos, casa 2', $customer->fresh()->complemento);

        // Campo é opcional -- limpar precisa gravar null, não string vazia.
        Livewire::actingAs($customer, 'portal')->test(ProfileEdit::class)
            ->set('complemento', '')
            ->call('save');

        $this->assertNull($customer->fresh()->complemento);
    }
}
