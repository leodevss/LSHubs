<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_host_returns_404(): void
    {
        Tenant::factory()->create(['subdomain' => 'schappo']);

        $this->get('http://nope.ardesk.test/')->assertNotFound();
    }

    public function test_suspended_tenant_returns_403(): void
    {
        Tenant::factory()->suspended()->create(['subdomain' => 'vitalis']);

        $this->get('http://vitalis.ardesk.test/')->assertForbidden();
    }

    public function test_active_tenant_subdomain_resolves(): void
    {
        Tenant::factory()->create(['subdomain' => 'schappo']);

        // Unauthenticated -> the public Hub Digital page renders (200), not
        // a 404/403 -- proves the tenant resolved successfully. Hub itself
        // has no auth guard (see routes/portal.php).
        $this->get('http://schappo.ardesk.test/')->assertOk();
    }

    public function test_custom_domain_requires_verification(): void
    {
        Tenant::factory()->create([
            'subdomain' => 'schappo',
            'custom_domain' => 'app.schappo.com.br',
            'custom_domain_verified_at' => null,
        ]);

        $this->get('http://app.schappo.com.br/')->assertNotFound();
    }

    public function test_verified_custom_domain_resolves(): void
    {
        Tenant::factory()->create([
            'subdomain' => 'schappo',
            'custom_domain' => 'app.schappo.com.br',
            'custom_domain_verified_at' => now(),
        ]);

        $this->get('http://app.schappo.com.br/')->assertOk();
    }

    public function test_dev_subdomain_has_no_tenant_context(): void
    {
        $this->get('http://painel.ardesk.test/')
            ->assertRedirect('http://painel.ardesk.test/login');
    }
}
