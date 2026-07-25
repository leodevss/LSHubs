<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class DemoCustomerSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::query()->each(function (Tenant $tenant) {
            Customer::factory()
                ->count(random_int(5, 10))
                ->create(['tenant_id' => $tenant->id]);
        });
    }
}
