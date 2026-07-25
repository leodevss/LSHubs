<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\Tenant>
 */
class TenantFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'subdomain' => Str::slug($name),
            'custom_domain' => null,
            'custom_domain_verified_at' => null,
            'status' => 'active',
            'plan_tier' => 'standard',
            'asaas_api_key' => null,
            'whatsapp_sender_number' => null,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'suspended']);
    }

    public function premium(): static
    {
        return $this->state(fn (array $attributes) => ['plan_tier' => 'premium']);
    }
}
