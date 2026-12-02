<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

class MasterRecordFactory extends Factory
{
    public function definition(): array
    {
        return ['company_id' => Company::factory(), 'type' => 'state', 'code' => fake()->unique()->bothify('ST###'), 'name' => 'Fictional State', 'active' => true];
    }
}
