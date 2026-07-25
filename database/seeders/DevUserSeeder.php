<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DevUserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->dev()->create([
            'name' => 'Leo Souza',
            'email' => 'leosouzadevs@gmail.com',
        ]);
    }
}
