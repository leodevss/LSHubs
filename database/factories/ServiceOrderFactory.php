<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\ServiceOrder>
 */
class ServiceOrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'status' => fake()->randomElement(['aberta', 'em_andamento', 'concluida', 'cancelada']),
            'description' => fake()->sentence(),
            'value' => fake()->randomFloat(2, 80, 1200),
            'scheduled_at' => fake()->dateTimeBetween('-1 month', '+1 month'),
            'completed_at' => null,
        ];
    }
}
