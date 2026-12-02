<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCompanyRequest;
use App\Http\Requests\SaveEmployeeRequest;
use App\Models\Company;
use App\Models\Employee;
use App\Support\IndiaGeography;
use App\Support\MasterDetails;
use App\Support\PfPeriodWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class WorkspaceController extends Controller
{
    public function index(Request $request): View
    {
        $companies = $request->user()->companies()->withCount('employees')->orderBy('name')->get();

        return view('dashboard', ['companies' => $companies, 'employeeCount' => $companies->sum('employees_count')]);
    }

    public function companyForm(Request $request, ?Company $company = null): View
    {
        if ($company?->exists) {
            $this->authorizeCompany($request, $company);
        }

        return view('company-form', ['company' => $company ?? new Company]);
    }

    public function saveCompany(SaveCompanyRequest $request, PfPeriodWorkflow $workflow, ?Company $company = null): RedirectResponse
    {
        if ($company?->exists) {
            $this->authorizeCompany($request, $company);
            $workflow->withCompanyLock($company, function (Company $lockedCompany) use ($request): void {
                $data = $request->validated();
                Validator::make($data, ['state_id' => ['nullable', 'integer', Rule::exists('master_records', 'id')->where('company_id', $lockedCompany->id)->where('type', 'state')->where(fn ($query) => $query->where('active', true)->when($lockedCompany->state_id, fn ($query) => $query->orWhere('id', $lockedCompany->state_id)))]])->validate();
                if (array_key_exists('profile', $data) && MasterDetails::calculationSettings($data['profile'] ?? [], 'company') != MasterDetails::calculationSettings($lockedCompany->profile ?? [], 'company') && $lockedCompany->pfPeriods()->whereNotNull('current_approval_id')->exists()) {
                    throw ValidationException::withMessages(['profile' => 'Reopen approved PF months before changing company PF coverage, rates or exemptions.']);
                }
                $lockedCompany->update($data);
            });
        } else {
            $company = DB::transaction(function () use ($request): Company {
                $company = $request->user()->companies()->create($request->safe()->except(['state_code']));
                app(IndiaGeography::class)->install($company);
                if ($code = $request->input('state_code')) {
                    $state = $company->masterRecords()->where('catalog_key', 'state:'.$code)->firstOrFail();
                    $company->update(['state_id' => $state->id]);
                }

                return $company;
            });
        }

        return redirect()->route('employees.index', $company)->with('success', 'Company details saved.');
    }

    public function employees(Request $request, Company $company): View
    {
        $this->authorizeCompany($request, $company);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:active,left']]);
        $query = $company->employees()->orderBy('code');
        if ($search = $filters['q'] ?? null) {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%');
            });
        }
        if (($filters['status'] ?? null) === 'active') {
            $query->whereNull('left_on');
        }
        if (($filters['status'] ?? null) === 'left') {
            $query->whereNotNull('left_on');
        }

        return view('employees', ['company' => $company, 'employees' => $query->paginate(15)->withQueryString(), 'total' => $company->employees()->count(), 'active' => $company->employees()->whereNull('left_on')->count(), 'pfMembers' => $company->employees()->whereNull('left_on')->where('pf_member', true)->count()]);
    }

    public function employeeForm(Request $request, Company $company, ?Employee $employee = null): View
    {
        $this->authorizeCompany($request, $company);
        $previousEmployee = null;
        $nextEmployee = null;
        if ($employee?->exists) {
            abort_unless($employee->company_id === $company->id, 404);
            $previousEmployee = $company->employees()->where('code', '<', $employee->code)->orderByDesc('code')->first(['id', 'code', 'name']);
            $nextEmployee = $company->employees()->where('code', '>', $employee->code)->orderBy('code')->first(['id', 'code', 'name']);
        }

        $sections = array_map(fn ($index) => 'master-section-'.$index, array_keys(config('masters.employee')));
        $requestedSection = $request->query('section');
        $activeSection = in_array($requestedSection, $sections, true) ? $requestedSection : $sections[0];

        if (! $employee?->exists) {
            $employee = new Employee(['pf_member' => true]);
            $employee->company()->associate($company);
        }

        return view('employee-form', ['company' => $company, 'employee' => $employee, 'previousEmployee' => $previousEmployee, 'nextEmployee' => $nextEmployee, 'activeSection' => $activeSection]);
    }

    public function saveEmployee(SaveEmployeeRequest $request, Company $company, PfPeriodWorkflow $workflow, ?Employee $employee = null): RedirectResponse
    {
        $this->authorizeCompany($request, $company);
        $data = $request->safe()->except(['photo', 'family_photo', 'remove_photo', 'remove_family_photo', 'save_action', 'active_section']);
        $savedEmployee = null;
        $uploads = [];
        $oldPaths = [];
        try {
            foreach (['photo', 'family_photo'] as $kind) {
                if ($request->hasFile($kind)) {
                    $path = $request->file($kind)->store('employee-photos', 'local');
                    if (! $path) {
                        throw ValidationException::withMessages([$kind => 'The photo could not be stored. Please try again.']);
                    }
                    $uploads[$kind] = $path;
                }
            }
            $workflow->withCompanyLock($company, function (Company $lockedCompany) use ($request, $employee, $workflow, $data, $uploads, &$oldPaths, &$savedEmployee): void {
                if ($employee?->exists) {
                    $employee->refresh();
                    abort_unless($employee->company_id === $lockedCompany->id, 404);
                }
                $workflow->assertEmployeeChangeAllowed($lockedCompany, $employee, $data);
                $record = $employee ?? new Employee;
                $validator = Validator::make($data, SaveEmployeeRequest::employeeRules($lockedCompany, $employee), SaveEmployeeRequest::employeeMessages());
                $validator->after(fn ($validator) => MasterDetails::checkDatesAndNominees($validator));
                $validator->validate();
                $data = MasterDetails::applyMasterLinks($lockedCompany, $data, $employee);
                $record->fill($data);
                foreach (['photo', 'family_photo'] as $kind) {
                    if (isset($uploads[$kind]) || $request->boolean('remove_'.$kind)) {
                        if ($record->{$kind.'_path'}) {
                            $oldPaths[] = $record->{$kind.'_path'};
                        }
                        $record->{$kind.'_path'} = $uploads[$kind] ?? null;
                    }
                }
                $record->company_id = $lockedCompany->id;
                $record->save();
                $savedEmployee = $record;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_values($uploads));
            throw $exception;
        }
        Storage::disk('local')->delete($oldPaths);

        if ($request->input('save_action') === 'continue') {
            return redirect()->route('employees.edit', ['company' => $company, 'employee' => $savedEmployee, 'section' => $request->input('active_section') ?: 'master-section-0'])->with('success', 'Employee details saved. You can continue editing.');
        }

        return redirect()->route('employees.index', $company)->with('success', 'Employee details saved.');
    }

    public function employeePhoto(Request $request, Company $company, Employee $employee, string $kind): BinaryFileResponse
    {
        $this->authorizeCompany($request, $company);
        abort_unless($employee->company_id === $company->id && in_array($kind, ['photo', 'family_photo'], true), 404);
        $path = $employee->{$kind.'_path'};
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function authorizeCompany(Request $request, Company $company): void
    {
        abort_unless($company->user_id === $request->user()->id, 404);
    }
}
