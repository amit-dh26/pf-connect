<?php

namespace Database\Factories;

use App\Models\MonthlyInput;
use App\Support\PfCalculator;
use Illuminate\Database\Eloquent\Factories\Factory;

class PfCalculationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'monthly_input_id' => MonthlyInput::factory(),
            'created_by' => fn (array $attributes) => MonthlyInput::findOrFail($attributes['monthly_input_id'])->employee->company->user_id,
            'rule_version' => config('pf.version'),
            'source_snapshot' => fn (array $attributes) => app(PfCalculator::class)->source(MonthlyInput::findOrFail($attributes['monthly_input_id'])),
            'source_hash' => fn (array $attributes) => app(PfCalculator::class)->fingerprint(MonthlyInput::findOrFail($attributes['monthly_input_id'])),
            'review' => ['coverage' => 'member', 'eps_eligible' => 'yes', 'epf_wages' => '15000.00', 'eps_wages' => '15000.00', 'edli_wages' => '15000.00', 'review_note' => 'Fictional reviewed standard case.'],
            'result' => ['employee_epf' => '1800.00', 'employer_total' => '1800.00', 'employer_eps' => '1250.00', 'employer_epf' => '550.00', 'edli_estimate' => '75.00'],
        ];
    }
}
