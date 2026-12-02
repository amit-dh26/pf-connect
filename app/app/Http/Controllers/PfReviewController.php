<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePfReviewRequest;
use App\Models\Company;
use App\Models\Employee;
use App\Support\PfCalculator;
use App\Support\PfPeriodWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PfReviewController extends Controller
{
    public function index(Request $request, Company $company, PfCalculator $calculator): View
    {
        $this->authorizeCompany($request, $company);
        $month = $this->month($request);
        $employees = $company->employees()->whereDate('joined_on', '<=', $month->endOfMonth())->where(function ($query) use ($month) {
            $query->whereNull('left_on')->orWhereDate('left_on', '>=', $month);
        })->with(['monthlyInputs' => fn ($query) => $query->where('month', $month->format('Y-m-d'))->with(['pfCalculations' => fn ($query) => $query->latest('id')])])->orderBy('code')->get();
        $totals = array_fill_keys(['employee_epf', 'employer_eps', 'employer_epf', 'edli_estimate'], '0.00');
        $current = 0;
        $rows = $employees->map(function ($employee) use ($calculator, &$totals, &$current) {
            $input = $employee->monthlyInputs->first();
            $calculation = $input?->pfCalculations->first();
            $status = ! $input ? 'Inputs missing' : (! $calculation ? 'Needs review' : ($calculation->source_hash === $calculator->fingerprint($input) ? 'Current' : 'Stale — review again'));
            if ($status === 'Current') {
                $current++;
                foreach (array_keys($totals) as $key) {
                    $totals[$key] = bcadd($totals[$key], $calculation->result[$key], 2);
                }
            }

            return compact('employee', 'input', 'calculation', 'status');
        });
        $supported = $month->gte(config('pf.first_month'));

        $locked = $company->pfPeriods()->where('month', $month->format('Y-m-d'))->whereNotNull('current_approval_id')->exists();

        return view('pf-review', compact('company', 'month', 'rows', 'totals', 'current', 'supported', 'locked'));
    }

    public function edit(Request $request, Company $company, Employee $employee): View
    {
        $this->authorizeCompany($request, $company);
        abort_unless($employee->company_id === $company->id, 404);
        $month = $this->month($request);
        $input = $employee->monthlyInputs()->where('month', $month->format('Y-m-d'))->firstOrFail();
        $calculations = $input->pfCalculations()->latest('id')->get();
        $latest = $calculations->first();
        $supported = $month->gte(config('pf.first_month'));

        $locked = $company->pfPeriods()->where('month', $month->format('Y-m-d'))->whereNotNull('current_approval_id')->exists();

        return view('pf-review-form', compact('company', 'employee', 'month', 'input', 'latest', 'calculations', 'supported', 'locked'));
    }

    public function store(SavePfReviewRequest $request, Company $company, Employee $employee, PfCalculator $calculator, PfPeriodWorkflow $workflow): RedirectResponse
    {
        $this->authorizeCompany($request, $company);
        abort_unless($employee->company_id === $company->id, 404);
        $month = $this->month($request);
        $workflow->withCompanyLock($company, function (Company $lockedCompany) use ($request, $employee, $month, $calculator, $workflow): void {
            $workflow->assertOpen($lockedCompany, $month->format('Y-m-d'));
            $lockedEmployee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $input = $lockedEmployee->monthlyInputs()->where('month', $month->format('Y-m-d'))->lockForUpdate()->firstOrFail();
            $input->setRelation('employee', $lockedEmployee);
            $review = $request->safe()->only(['coverage', 'eps_eligible', 'epf_wages', 'eps_wages', 'edli_wages', 'review_note']);
            foreach (['epf_wages', 'eps_wages', 'edli_wages'] as $key) {
                $review[$key] = $review['coverage'] === 'excluded' ? '0.00' : bcadd((string) $review[$key], '0', 2);
            }
            if ($review['coverage'] === 'excluded') {
                $review['eps_eligible'] = 'no';
            }
            $result = $calculator->calculate($input, $review);
            $source = $calculator->source($input);
            $hash = $calculator->fingerprint($input);
            $latest = $input->pfCalculations()->latest('id')->first();
            if ($latest && $latest->source_hash === $hash && $latest->review == $review) {
                return;
            }
            $input->pfCalculations()->create(['created_by' => $request->user()->id, 'rule_version' => config('pf.version'), 'source_hash' => $hash, 'source_snapshot' => $source, 'review' => $review, 'result' => $result]);
        });

        return redirect()->route('pf-review.index', ['company' => $company, 'month' => $month->format('Y-m')])->with('success', 'PF review calculation saved. This is a review snapshot, not an approved payroll or filing.');
    }

    private function month(Request $request): CarbonImmutable
    {
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m', 'regex:/^20\d{2}-\d{2}$/']]);

        return CarbonImmutable::createFromFormat('!Y-m', $data['month'] ?? now()->format('Y-m'));
    }

    private function authorizeCompany(Request $request, Company $company): void
    {
        abort_unless($company->user_id === $request->user()->id, 404);
    }
}
