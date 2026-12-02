<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use App\Support\PfCalculator;
use App\Support\PfPeriodWorkflow;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoEcrSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo ECR data may only be installed in local or testing environments.');
        }
        $this->call(DemoPfApprovalSeeder::class);
        $user = User::where('email', 'demo@pfconnect.test')->firstOrFail();
        $company = $user->companies()->firstOrCreate(['code' => 'DEMO-ECR'], ['name' => 'Demo ECR Export', 'city' => 'Mumbai', 'address' => 'Fictional ECR format examples only. Never upload these identifiers.']);
        if (! $company->is_demo) {
            $company->forceFill(['is_demo' => true])->save();
        }
        app(PfPeriodWorkflow::class)->withCompanyLock($company, function (Company $lockedCompany) use ($user): void {
            if ($lockedCompany->pfPeriods()->whereNotNull('current_approval_id')->exists()) {
                return;
            }
            $calculator = app(PfCalculator::class);
            foreach ([['ECR001', 'Demo Ecr Asha', '10000.00', '12000'], ['ECR002', 'Demo Ecr Ravi', '15000.00', '17000'], ['ECR003', 'Demo Ecr Neha', '25000.00', '27000']] as $index => [$code, $name, $wage, $gross]) {
                $employee = $lockedCompany->employees()->firstOrCreate(['code' => $code], ['name' => $name, 'designation' => 'Demo Executive', 'uan' => sprintf('000000008%03d', $index + 1), 'joined_on' => '2026-01-01', 'basic_wage' => $wage, 'pf_member' => true]);
                $input = $employee->monthlyInputs()->firstOrCreate(['month' => '2026-10-01'], ['paid_days' => '31.00', 'ncp_days' => 0, 'earned_basic' => $wage, 'earned_da' => '0.00', 'earned_other' => '2000.00', 'ecr_gross_wages' => $gross, 'ecr_refund_advances' => '0', 'remarks' => 'Fictional complete-month inputs for test-only ECR export.', 'updated_by' => $user->id]);
                if ($input->pfCalculations()->exists()) {
                    continue;
                }
                $input->setRelation('employee', $employee);
                $review = ['coverage' => 'member', 'eps_eligible' => 'yes', 'epf_wages' => $wage, 'eps_wages' => $wage, 'edli_wages' => $wage, 'review_note' => 'Fictional capped wage and EPS-eligible case for structural export testing only.'];
                $input->pfCalculations()->create(['created_by' => $user->id, 'rule_version' => config('pf.version'), 'source_hash' => $calculator->fingerprint($input), 'source_snapshot' => $calculator->source($input), 'review' => $review, 'result' => $calculator->calculate($input, $review)]);
            }
        });
    }
}
