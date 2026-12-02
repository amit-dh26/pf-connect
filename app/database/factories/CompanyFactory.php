<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'code' => fake()->unique()->bothify('CO-####'), 'name' => fake()->company(), 'city' => fake()->city()];
    }
}
