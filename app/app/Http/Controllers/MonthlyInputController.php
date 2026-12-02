<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveMonthlyInputRequest;
use App\Models\Company;
use App\Models\Employee;
use App\Models\MonthlyInput;
use App\Support\PfPeriodWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonthlyInputController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $this->authorizeCompany($request, $company);
        $month = $this->month($request);
        $employees = $company->employees()->whereDate('joined_on', '<=', $month->endOfMonth())->where(function ($query) use ($month) {
            $query->whereNull('left_on')->orWhereDate('left_on', '>=', $month);
        })->with(['monthlyInputs' => fn ($query) => $query->where('month', $month->format('Y-m-d'))])->orderBy('code')->get();
        $saved = $employees->filter(fn ($employee) => $employee->monthlyInputs->isNotEmpty());
        $enteredEarnings = $saved->reduce(fn (string $total, $employee) => bcadd($total, $employee->monthlyInputs->first()->entered_earnings, 2), '0.00');

        $locked = $company->pfPeriods()->where('month', $month->format('Y-m-d'))->whereNotNull('current_approval_id')->exists();

        return view('monthly-inputs', compact('company', 'month', 'employees', 'saved', 'enteredEarnings', 'locked'));
    }

    public function edit(Request $request, Company $company, Employee $employee): View
    {
        $this->authorizeCompany($request, $company);
        abort_unless($employee->company_id === $company->id, 404);
        $month = $this->month($request);
        $input = $employee->monthlyInputs()->where('month', $month->format('Y-m-d'))->first() ?? new MonthlyInput;

        $locked = $company->pfPeriods()->where('month', $month->format('Y-m-d'))->whereNotNull('current_approval_id')->exists();

        return view('monthly-input-form', compact('company', 'employee', 'month', 'input', 'locked'));
    }

    public function update(SaveMonthlyInputRequest $request, Company $company, Employee $employee, PfPeriodWorkflow $workflow): RedirectResponse
    {
        $this->authorizeCompany($request, $company);
        abort_unless($employee->company_id === $company->id, 404);
        $data = $request->validated();
        $data['month'] .= '-01';
        $data['updated_by'] = $request->user()->id;
        $workflow->withCompanyLock($company, function (Company $lockedCompany) use ($workflow, $employee, $data): void {
            $workflow->assertOpen($lockedCompany, $data['month']);
            $employee->monthlyInputs()->updateOrCreate(['month' => $data['month']], $data);
        });

        return redirect()->route('monthly-inputs.index', ['company' => $company, 'month' => $request->input('month')])->with('success', 'Monthly inputs saved for '.$employee->name.'. Any earlier PF review must be checked again if its inputs changed.');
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
