<?php

namespace Tests\Feature;

use App\Livewire\Admin\Profile\Edit as ProfileEdit;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tentar assinar sem CNPJ/CPF cadastrado precisa apontar pro lugar certo
 * (Minha Conta -> Dados da empresa) e deixar o lojista resolver na hora,
 * sem precisar sair procurando onde cadastrar.
 */
class AdminBillingDocumentNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_paying_without_a_document_number_shows_a_clickable_fix_it_now_link(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->subDay(), 'document_number' => null]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(ProfileEdit::class)
            ->call('pay')
            ->assertSet('billingErrorIsMissingDocument', true)
            ->assertSee('Cadastre o CNPJ ou CPF da empresa')
            ->assertSee('Cadastre agora')
            ->assertSee("modal = 'company'", false);
    }

    public function test_document_number_saved_via_the_modal_clears_the_billing_block(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->subDay(), 'document_number' => null]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(ProfileEdit::class)
            ->set('documentNumber', '12345678000199')
            ->call('saveCompany')
            ->assertDispatched('company-saved');

        $this->assertSame('12345678000199', $tenant->fresh()->document_number);
    }
}
