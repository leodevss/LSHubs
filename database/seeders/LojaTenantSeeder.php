<?php

namespace Database\Seeders;

use App\Models\HubModuleSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class LojaTenantSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::factory()->create([
            'name' => 'Loja Demo',
            'slug' => 'loja',
            'subdomain' => 'loja',
            'plan_tier' => 'standard',
            'status' => 'active',
        ]);

        User::factory()->admin($tenant)->create([
            'name' => 'Loja Demo Admin',
            'email' => 'loja@ardesk.test',
        ]);

        HubModuleSetting::query()->create([
            'tenant_id' => $tenant->id,
            'address_button_enabled' => true,
            'quick_quote_button_enabled' => true,
            'client_area_enabled' => true,
        ]);
    }
}
