<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use App\Support\PfCalculator;
use App\Support\PfPeriodWorkflow;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoPfApprovalSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo approval data may only be installed in local or testing environments.');
        }
        $this->call(DemoPfReviewSeeder::class);
        $user = User::where('email', 'demo@pfconnect.test')->firstOrFail();
        $company = $user->companies()->firstOrCreate(['code' => 'DEMO-APP'], ['name' => 'Demo Approval Workflow', 'city' => 'Mumbai', 'address' => 'Fictional approval-workflow examples. Not for live payroll or filing.']);
        if (! $company->is_demo) {
            $company->forceFill(['is_demo' => true])->save();
        }
        app(PfPeriodWorkflow::class)->withCompanyLock($company, function (Company $lockedCompany) use ($user): void {
            if ($lockedCompany->pfPeriods()->whereNotNull('current_approval_id')->exists()) {
                return;
            }
            $calculator = app(PfCalculator::class);
            foreach ([['APP001', 'Demo Asha', '10000.00'], ['APP002', 'Demo Ravi', '15000.00'], ['APP003', 'Demo Neha', '25000.00']] as $index => [$code, $name, $wage]) {
                $employee = $lockedCompany->employees()->firstOrCreate(['code' => $code], ['name' => $name, 'designation' => 'Demo Executive', 'uan' => sprintf('000000009%03d', $index + 1), 'joined_on' => '2026-01-01', 'basic_wage' => $wage, 'pf_member' => true]);
                $input = $employee->monthlyInputs()->firstOrCreate(['month' => '2026-10-01'], ['paid_days' => '31.00', 'ncp_days' => 0, 'earned_basic' => $wage, 'earned_da' => '0.00', 'earned_other' => '2000.00', 'remarks' => 'Fictional complete-month input for approval testing.', 'updated_by' => $user->id]);
                if ($input->pfCalculations()->exists()) {
                    continue;
                }
                $input->setRelation('employee', $employee);
                $review = ['coverage' => 'member', 'eps_eligible' => 'yes', 'epf_wages' => $wage, 'eps_wages' => $wage, 'edli_wages' => $wage, 'review_note' => 'Fictional standard capped case for approval testing; eligibility and wage bases assumed for this demo only.'];
                $input->pfCalculations()->create(['created_by' => $user->id, 'rule_version' => config('pf.version'), 'source_hash' => $calculator->fingerprint($input), 'source_snapshot' => $calculator->source($input), 'review' => $review, 'result' => $calculator->calculate($input, $review)]);
            }
        });
    }
}
