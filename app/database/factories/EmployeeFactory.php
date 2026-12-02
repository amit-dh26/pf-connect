<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return ['company_id' => Company::factory(), 'code' => fake()->unique()->bothify('EMP-####'), 'name' => fake()->name(), 'joined_on' => '2026-01-01', 'designation' => 'Executive', 'basic_wage' => '15000.00', 'pf_member' => true];
    }
}
