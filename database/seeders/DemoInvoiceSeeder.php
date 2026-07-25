<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Invoice;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

class DemoInvoiceSeeder extends Seeder
{
    public function run(): void
    {
        TenantContext::runWithoutTenant(function () {
            Customer::query()->with('serviceOrders')->each(function (Customer $customer) {
                $serviceOrder = $customer->serviceOrders->first();

                Invoice::factory()
                    ->count(random_int(1, 3))
                    ->create([
                        'tenant_id' => $customer->tenant_id,
                        'customer_id' => $customer->id,
                        'service_order_id' => random_int(0, 1) ? $serviceOrder?->id : null,
                    ]);
            });
        });
    }
}
