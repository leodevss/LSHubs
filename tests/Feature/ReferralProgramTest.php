<?php

namespace Tests\Feature;

use App\Livewire\Public\Signup;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReferralProgramTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_tenant_gets_a_unique_referral_code_on_creation(): void
    {
        $a = Tenant::factory()->create();
        $b = Tenant::factory()->create();

        $this->assertNotEmpty($a->referral_code);
        $this->assertNotEmpty($b->referral_code);
        $this->assertNotSame($a->referral_code, $b->referral_code);
    }

    public function test_signup_prefills_and_resolves_the_referral_code_from_the_query_string(): void
    {
        $referrer = Tenant::factory()->create(['name' => 'Salão da Ana']);

        Livewire::withQueryParams(['ref' => strtolower($referrer->referral_code)])
            ->test(Signup::class)
            ->assertSet('referralCode', $referrer->referral_code)
            ->assertSet('referrerName', 'Salão da Ana');
    }

    public function test_signup_shows_no_referrer_name_for_an_unknown_code(): void
    {
        Livewire::test(Signup::class)
            ->set('referralCode', 'NOEXIST')
            ->assertSet('referrerName', null);
    }

    public function test_completing_signup_with_a_valid_referral_code_links_the_new_tenant_to_the_referrer(): void
    {
        $referrer = Tenant::factory()->create();

        Livewire::test(Signup::class)
            ->set('name', 'Nova Empresa')
            ->set('subdomain', 'novaempresa')
            ->call('goToStep2')
            ->call('selectPlanSimple')
            ->set('referralCode', $referrer->referral_code)
            ->set('adminName', 'Carlos Souza')
            ->set('adminEmail', 'carlos@example.com')
            ->set('adminPassword', 'password123')
            ->call('save');

        TenantContext::runWithoutTenant(function () use ($referrer) {
            $tenant = Tenant::where('subdomain', 'novaempresa')->firstOrFail();

            $this->assertSame($referrer->id, $tenant->referred_by_tenant_id);
        });
    }

    public function test_completing_signup_with_an_invalid_referral_code_does_not_block_signup(): void
    {
        Livewire::test(Signup::class)
            ->set('name', 'Nova Empresa')
            ->set('subdomain', 'novaempresa2')
            ->call('goToStep2')
            ->call('selectPlanSimple')
            ->set('referralCode', 'NAOEXISTE')
            ->set('adminName', 'Carlos Souza')
            ->set('adminEmail', 'carlos2@example.com')
            ->set('adminPassword', 'password123')
            ->call('save');

        TenantContext::runWithoutTenant(function () {
            $tenant = Tenant::where('subdomain', 'novaempresa2')->firstOrFail();

            $this->assertNull($tenant->referred_by_tenant_id);
        });
    }

    public function test_grant_referral_reward_extends_subscription_for_both_referrer_and_referred(): void
    {
        $referrer = Tenant::factory()->create(['subscription_active_until' => null]);
        $referred = Tenant::factory()->create([
            'referred_by_tenant_id' => $referrer->id,
            'subscription_active_until' => null,
        ]);

        $referred->grantReferralRewardIfEligible();

        $referrer->refresh();
        $referred->refresh();

        $this->assertNotNull($referred->referral_reward_granted_at);
        $this->assertTrue(now()->addDays(29)->lt($referrer->subscription_active_until));
        $this->assertTrue(now()->addDays(29)->lt($referred->subscription_active_until));
    }

    public function test_grant_referral_reward_is_a_one_time_bonus(): void
    {
        $referrer = Tenant::factory()->create();
        $referred = Tenant::factory()->create(['referred_by_tenant_id' => $referrer->id]);

        $referred->grantReferralRewardIfEligible();
        $referrer->refresh();
        $firstReferrerDeadline = $referrer->subscription_active_until;

        $referred->refresh();
        $referred->grantReferralRewardIfEligible();
        $referrer->refresh();

        $this->assertTrue($referrer->subscription_active_until->equalTo($firstReferrerDeadline));
    }

    public function test_grant_referral_reward_does_nothing_without_a_referrer(): void
    {
        $tenant = Tenant::factory()->create(['subscription_active_until' => null]);

        $tenant->grantReferralRewardIfEligible();

        $this->assertNull($tenant->fresh()->referral_reward_granted_at);
        $this->assertNull($tenant->fresh()->subscription_active_until);
    }

    public function test_platform_payment_webhook_grants_the_referral_reward(): void
    {
        config(['services.platform_asaas.webhook_token' => 'test-token']);

        $referrer = Tenant::factory()->create(['subscription_active_until' => null]);
        $referred = Tenant::factory()->create([
            'referred_by_tenant_id' => $referrer->id,
            'subscription_active_until' => null,
        ]);

        $response = $this->withHeader('asaas-access-token', 'test-token')
            ->post('http://'.config('ardesk.base_domain').'/webhooks/platform-asaas', [
                'event' => 'PAYMENT_CONFIRMED',
                'payment' => ['externalReference' => (string) $referred->id],
            ]);

        $response->assertNoContent(200);

        $referrer->refresh();
        $referred->refresh();

        $this->assertNotNull($referred->referral_reward_granted_at);
        // 30 days from the payment itself + 30 bonus days for the referral.
        $this->assertTrue(now()->addDays(59)->lt($referred->subscription_active_until));
        $this->assertTrue(now()->addDays(29)->lt($referrer->subscription_active_until));
    }

    public function test_referrals_admin_page_lists_referred_tenants_and_shows_own_code(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();

        $rewarded = Tenant::factory()->create([
            'name' => 'Oficina do João',
            'referred_by_tenant_id' => $tenant->id,
            'referral_reward_granted_at' => now(),
        ]);
        $onTrial = Tenant::factory()->create([
            'name' => 'Barbearia Nova',
            'referred_by_tenant_id' => $tenant->id,
            'trial_ends_at' => now()->addDays(5),
        ]);

        $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin/indique-e-ganhe")
            ->assertOk()
            ->assertSee($tenant->referral_code)
            ->assertSee('Oficina do João')
            ->assertSee('Barbearia Nova')
            ->assertSee('recompensa aplicada')
            ->assertSee('Em teste grátis');
    }
}
