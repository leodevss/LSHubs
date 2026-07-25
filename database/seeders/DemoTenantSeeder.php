<?php

namespace Database\Seeders;

use App\Models\HubModuleSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoTenantSeeder extends Seeder
{
    /**
     * Fixed, memorable subdomains for local dev -- not random Faker values,
     * so manual testing has stable URLs (e.g. schappo.ardesk.test).
     */
    public function run(): void
    {
        $tenants = [
            ['name' => 'Schappo Climatização', 'subdomain' => 'schappo', 'plan_tier' => 'premium', 'status' => 'active'],
            ['name' => 'Oficina Bom Motor', 'subdomain' => 'bommotor', 'plan_tier' => 'standard', 'status' => 'active'],
            ['name' => 'Clínica Vitalis', 'subdomain' => 'vitalis', 'plan_tier' => 'standard', 'status' => 'suspended'],
        ];

        foreach ($tenants as $index => $data) {
            $tenant = Tenant::factory()->create([
                'name' => $data['name'],
                'slug' => $data['subdomain'],
                'subdomain' => $data['subdomain'],
                'plan_tier' => $data['plan_tier'],
                'status' => $data['status'],
            ]);

            User::factory()->admin($tenant)->create([
                'name' => $data['name'].' Admin',
                'email' => $data['subdomain'].'@ardesk.test',
            ]);

            HubModuleSetting::query()->create([
                'tenant_id' => $tenant->id,
                'address_button_enabled' => true,
                'quick_quote_button_enabled' => $index !== 1,
                'client_area_enabled' => true,
            ]);
        }
    }
}
