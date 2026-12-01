<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Support\HubVisits;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Visitas do Hub por aparelho (celular x computador). */
class HubVisitStatsTest extends TestCase
{
    use RefreshDatabase;

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';

    private const ANDROID = 'Mozilla/5.0 (Linux; Android 14; SM-A546E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0 Mobile Safari/537.36';

    private const WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0 Safari/537.36';

    public function test_device_detection_ignores_bots_and_link_previews(): void
    {
        $this->assertSame('mobile', HubVisits::deviceFrom(self::IPHONE));
        $this->assertSame('mobile', HubVisits::deviceFrom(self::ANDROID));
        $this->assertSame('desktop', HubVisits::deviceFrom(self::WINDOWS));
        $this->assertNull(HubVisits::deviceFrom('WhatsApp/2.23.20.0 A'));
        $this->assertNull(HubVisits::deviceFrom('facebookexternalhit/1.1'));
        $this->assertNull(HubVisits::deviceFrom('Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'));
        $this->assertNull(HubVisits::deviceFrom(''));
    }

    public function test_hub_visits_are_counted_per_day_and_device(): void
    {
        $tenant = Tenant::factory()->create(['subdomain' => 'lojavisitas', 'hub_assistant_enabled' => true]);

        $this->withHeader('User-Agent', self::IPHONE)->get('http://lojavisitas.ardesk.test/')->assertOk();
        $this->withHeader('User-Agent', self::ANDROID)->get('http://lojavisitas.ardesk.test/')->assertOk();
        $this->withHeader('User-Agent', self::WINDOWS)->get('http://lojavisitas.ardesk.test/')->assertOk();
        $this->withHeader('User-Agent', 'WhatsApp/2.23.20.0 A')->get('http://lojavisitas.ardesk.test/')->assertOk();

        $row = DB::table('hub_visit_stats')->where('tenant_id', $tenant->id)->sole();
        $this->assertSame(2, (int) $row->mobile);
        $this->assertSame(1, (int) $row->desktop);
        $this->assertSame(['mobile' => 2, 'desktop' => 1, 'total' => 3, 'mobile_pct' => 67], HubVisits::summary($tenant));
    }

    public function test_store_dashboard_shows_mobile_share(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(5)]);
        DB::table('hub_visit_stats')->insert(['tenant_id' => $tenant->id, 'date' => now()->toDateString(), 'mobile' => 8, 'desktop' => 2]);
        TenantContext::set($tenant);
        $admin = User::factory()->admin($tenant)->create();

        Livewire::actingAs($admin, 'admin')->test(\App\Livewire\Admin\Dashboard::class)->assertSee('80% pelo celular');
    }

    public function test_dev_dashboard_shows_platform_split(): void
    {
        $t = Tenant::factory()->create();
        DB::table('hub_visit_stats')->insert(['tenant_id' => $t->id, 'date' => now()->toDateString(), 'mobile' => 3, 'desktop' => 1]);
        $dev = User::factory()->dev()->create();

        Livewire::actingAs($dev, 'dev')->test(\App\Livewire\Dev\Dashboard::class)->assertSee('Visitas nos Hubs')->assertSee('Celular 75%');
    }
}
