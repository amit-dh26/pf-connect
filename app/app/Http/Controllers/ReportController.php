<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function employees(Request $request, Company $company): View|StreamedResponse
    {
        abort_unless($company->user_id === $request->user()->id, 404);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:active,left'], 'pf' => ['nullable', 'in:yes,no'], 'format' => ['nullable', 'in:csv'], 'location_id' => ['nullable', 'integer', Rule::exists('master_records', 'id')->where('company_id', $company->id)->where('type', 'location')], 'state_id' => ['nullable', 'integer', Rule::exists('master_records', 'id')->where('company_id', $company->id)->where('type', 'state')]]);
        $query = $company->employees()->with('location.state')->orderBy('code');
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
        if (! empty($filters['pf'])) {
            $query->where('pf_member', $filters['pf'] === 'yes');
        }
        if (! empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }
        if (! empty($filters['state_id'])) {
            $query->whereHas('location', fn ($query) => $query->where('state_id', $filters['state_id']));
        }
        $employees = $query->get();
        $locations = $company->masterRecords()->where('type', 'location')->orderBy('name')->get();
        $states = $company->masterRecords()->where('type', 'state')->orderBy('name')->get();
        $selectedLocation = $locations->find($filters['location_id'] ?? null);
        $selectedState = $states->find($filters['state_id'] ?? null);
        if (($filters['format'] ?? null) === 'csv') {
            return response()->streamDownload(function () use ($employees): void {
                $output = fopen('php://output', 'w');
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, ['Employee code', 'Name', 'Designation', 'Date of joining', 'Date of leaving', 'Monthly basic wage (INR)', 'PF member', 'UAN (masked)', 'Location', 'State'], ',', '"', '');
                foreach ($employees as $employee) {
                    $row = [$employee->code, $employee->name, $employee->designation ?? '', $employee->joined_on->format('Y-m-d'), $employee->left_on?->format('Y-m-d') ?? '', $employee->basic_wage, $employee->pf_member ? 'Yes' : 'No', $employee->uan ? '********'.substr($employee->uan, -4) : '', $employee->location?->name ?? data_get($employee->profile, 'location', ''), $employee->location?->state?->name ?? ''];
                    $row = array_map(fn ($value) => preg_match('/^[\s\x00-\x1F]*[=+@-]/u', $value) ? "'".$value : $value, $row);
                    fputcsv($output, $row, ',', '"', '');
                }
                fclose($output);
            }, 'employee-register-'.$company->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        $totalBasic = $employees->reduce(fn (string $total, $employee) => bcadd($total, $employee->basic_wage, 2), '0.00');

        return view('employee-register', compact('company', 'employees', 'totalBasic', 'locations', 'states', 'selectedLocation', 'selectedState'));
    }
}
