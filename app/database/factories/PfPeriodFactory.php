<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

class PfPeriodFactory extends Factory
{
    public function definition(): array
    {
        return ['company_id' => Company::factory(), 'month' => '2026-10-01'];
    }
}
