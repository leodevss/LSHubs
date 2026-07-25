<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Support\CpfGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'cpf' => CpfGenerator::generate(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->numerify('11#########'),
            'address_line' => fake()->streetAddress(),
            'address_city' => fake()->city(),
            'address_state' => fake()->stateAbbr(),
            'address_zip' => fake()->numerify('#####-###'),
            'latitude' => fake()->latitude(-33, 5),
            'longitude' => fake()->longitude(-73, -35),
        ];
    }
}
