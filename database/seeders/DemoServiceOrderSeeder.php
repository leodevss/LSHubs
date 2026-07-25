<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

class DemoServiceOrderSeeder extends Seeder
{
    public function run(): void
    {
        // Customer is tenant-scoped and fails closed with no tenant bound;
        // a console command legitimately needs cross-tenant visibility here.
        TenantContext::runWithoutTenant(function () {
            Customer::query()->each(function (Customer $customer) {
                ServiceOrder::factory()
                    ->count(random_int(0, 3))
                    ->create([
                        'tenant_id' => $customer->tenant_id,
                        'customer_id' => $customer->id,
                    ]);
            });
        });
    }
}
