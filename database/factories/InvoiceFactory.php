<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        $status = fake()->randomElement(['pendente', 'pago', 'atrasado']);

        return [
            'customer_id' => Customer::factory(),
            'service_order_id' => null,
            'amount' => fake()->randomFloat(2, 80, 1200),
            'due_date' => fake()->dateTimeBetween('-1 month', '+1 month'),
            'status' => $status,
            'paid_at' => $status === 'pago' ? fake()->dateTimeBetween('-1 month', 'now') : null,
        ];
    }
}
