<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\PfCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoPfReviewSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo PF reviews may only be installed in local or testing environments.');
        }
        $this->call(DemoMonthlyInputSeeder::class);
        $user = User::where('email', 'demo@pfconnect.test')->firstOrFail();
        $calculator = app(PfCalculator::class);
        DB::transaction(function () use ($user, $calculator): void {
            foreach ($user->companies()->whereIn('code', ['DEMO-ACS', 'DEMO-SMF', 'DEMO-HSS'])->get() as $company) {
                $company = $company->newQuery()->whereKey($company->id)->lockForUpdate()->firstOrFail();
                if ($company->pfPeriods()->whereNotNull('current_approval_id')->exists()) {
                    continue;
                }
                foreach ($company->employees()->whereIn('code', ['EMP001', 'EMP002', 'EMP003'])->with('monthlyInputs')->get() as $employee) {
                    foreach ($employee->monthlyInputs as $input) {
                        if ($input->pfCalculations()->exists()) {
                            continue;
                        }
                        $input->setRelation('employee', $employee);
                        $wages = bcadd($input->earned_basic, $input->earned_da, 2);
                        if (bccomp($wages, config('pf.wage_ceiling'), 2) === 1) {
                            $wages = config('pf.wage_ceiling');
                        }
                        $review = ['coverage' => 'member', 'eps_eligible' => 'yes', 'epf_wages' => $wages, 'eps_wages' => $wages, 'edli_wages' => $wages, 'review_note' => 'Fictional standard-case fixture: EPS eligibility assumed for this demo only; Basic + DA assumed to be the reviewed wage base. Not a live payroll determination.'];
                        $input->pfCalculations()->create(['created_by' => $user->id, 'rule_version' => config('pf.version'), 'source_hash' => $calculator->fingerprint($input), 'source_snapshot' => $calculator->source($input), 'review' => $review, 'result' => $calculator->calculate($input, $review)]);
                    }
                }
            }
        });
    }
}
