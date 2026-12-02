<?php

namespace Database\Factories;

use App\Models\PfApproval;
use Illuminate\Database\Eloquent\Factories\Factory;

class EcrExportFactory extends Factory
{
    public function definition(): array
    {
        $contents = "100000000001#~#Test Member#~#17000#~#15000#~#15000#~#15000#~#1800#~#1250#~#550#~#0#~#0\r\n";

        return [
            'pf_approval_id' => PfApproval::factory(),
            'created_by' => fn (array $attributes) => PfApproval::findOrFail($attributes['pf_approval_id'])->approved_by,
            'spec_version' => config('ecr.version'),
            'mode' => 'test',
            'filename' => 'TESTONLYECRFIXTURE.txt',
            'member_count' => 1,
            'totals' => ['employee_epf' => '1800.00', 'employer_total' => '1800.00', 'employer_eps' => '1250.00', 'employer_epf' => '550.00', 'edli_estimate' => '75.00'],
            'contents' => $contents,
            'checksum' => hash('sha256', $contents),
        ];
    }
}
