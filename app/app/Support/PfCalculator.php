<?php

namespace App\Support;

use App\Models\MonthlyInput;
use Illuminate\Validation\ValidationException;

class PfCalculator
{
    public function source(MonthlyInput $input): array
    {
        $employee = $input->employee;

        $source = [
            'rules' => config('pf'),
            'input' => $input->only(['id', 'month', 'paid_days', 'ncp_days', 'earned_basic', 'earned_da', 'earned_other']),
            'employee' => $employee->only(['id', 'company_id', 'code', 'name', 'joined_on', 'left_on', 'basic_wage', 'pf_member', 'uan']),
        ];
        $settings = array_filter([
            'company' => MasterDetails::calculationSettings($employee->company->profile ?? [], 'company'),
            'employee' => MasterDetails::calculationSettings($employee->profile ?? [], 'employee'),
        ]);
        if ($settings) {
            $source['master_settings'] = $settings;
        }

        return $source;
    }

    public function fingerprint(MonthlyInput $input): string
    {
        return hash('sha256', json_encode($this->source($input), JSON_THROW_ON_ERROR));
    }

    public function calculate(MonthlyInput $input, array $review): array
    {
        if ($input->month->lt(config('pf.first_month'))) {
            throw ValidationException::withMessages(['month' => 'This calculation profile starts with October 2026. September transition and earlier months are not supported yet.']);
        }
        MasterDetails::assertSupportedPfSettings($input->employee, $review);
        if ($review['coverage'] === 'excluded') {
            return array_fill_keys(['employee_epf', 'employer_total', 'employer_eps', 'employer_epf', 'edli_estimate'], '0.00');
        }
        if (bccomp($review['epf_wages'], $input->entered_earnings, 2) === 1) {
            throw ValidationException::withMessages(['epf_wages' => 'Reviewed EPF wages cannot exceed the total earnings entered for this month. Correct the monthly inputs first if earnings are missing.']);
        }

        $employee = $this->contribution($review['epf_wages'], config('pf.employee_rate'));
        $employer = $this->contribution($review['epf_wages'], config('pf.employer_rate'));
        $eps = $this->contribution($review['eps_wages'], config('pf.eps_rate'));

        return [
            'employee_epf' => $employee,
            'employer_total' => $employer,
            'employer_eps' => $eps,
            'employer_epf' => bcsub($employer, $eps, 2),
            'edli_estimate' => $this->contribution($review['edli_wages'], config('pf.edli_rate')),
        ];
    }

    private function contribution(string $wages, string $rate): string
    {
        $amount = bcdiv(bcmul($wages, $rate, 6), '100', 6);

        return bcadd(bcadd($amount, '0.5', 0), '0', 2);
    }
}
