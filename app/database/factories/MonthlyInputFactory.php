<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MonthlyInputFactory extends Factory
{
    public function definition(): array
    {
        return ['employee_id' => Employee::factory(), 'month' => '2026-10-01', 'paid_days' => '29.00', 'ncp_days' => 2, 'earned_basic' => '15000.50', 'earned_da' => '500.00', 'earned_other' => '1000.00', 'updated_by' => User::factory()];
    }
}
