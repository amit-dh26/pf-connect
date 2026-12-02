<?php

namespace Database\Factories;

use App\Models\PfPeriod;
use App\Support\PfPeriodWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

class PfApprovalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pf_period_id' => PfPeriod::factory(),
            'revision' => 1,
            'approved_by' => fn (array $attributes) => PfPeriod::findOrFail($attributes['pf_period_id'])->company->user_id,
            'note' => 'Fictional approval for model tests.',
            'snapshot' => function (array $attributes): array {
                $period = PfPeriod::findOrFail($attributes['pf_period_id']);
                $snapshot = app(PfPeriodWorkflow::class)->preview($period->company, CarbonImmutable::parse($period->month));
                $snapshot['approved_by'] = $period->company->user->only(['id', 'name']);
                $snapshot['rules'] = config('pf');

                return $snapshot;
            },
        ];
    }
}
