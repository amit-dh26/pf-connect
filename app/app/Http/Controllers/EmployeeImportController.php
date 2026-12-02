<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Support\EmployeeCsvImporter;
use App\Support\MasterDetails;
use App\Support\PfPeriodWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeImportController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $this->authorizeCompany($request, $company);

        return view('employee-import', ['company' => $company]);
    }

    public function template(Request $request, Company $company): StreamedResponse
    {
        $this->authorizeCompany($request, $company);

        $headers = EmployeeCsvImporter::HEADERS;
        if ($request->boolean('extended')) {
            $headers = [...$headers, 'location_id', ...array_keys(MasterDetails::fields('employee'))];
        }

        return response()->streamDownload(function () use ($headers): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers, ',', '"', '', "\r\n");
            fputcsv($file, array_pad(['EMP001', 'Sample Employee', 'Technician', '', '2026-01-01', '', '15000.00', '1'], count($headers), ''), ',', '"', '', "\r\n");
            fclose($file);
        }, 'employee-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function preview(Request $request, Company $company, EmployeeCsvImporter $importer, PfPeriodWorkflow $workflow): View
    {
        $this->authorizeCompany($request, $company);
        $request->session()->forget('employee_import');
        $request->validate(['csv' => ['required', 'file', 'max:2048', 'extensions:csv,txt']]);
        $rows = $importer->parse($request->file('csv')->getRealPath(), $company);
        foreach ($rows as $line => $row) {
            try {
                $workflow->assertEmployeeChangeAllowed($company, null, $row);
            } catch (ValidationException $exception) {
                throw ValidationException::withMessages(['csv' => "CSV record {$line}: ".$exception->validator->errors()->first()]);
            }
        }
        $token = (string) Str::uuid();
        $request->session()->put('employee_import', ['company' => $company->id, 'user' => $request->user()->id, 'expires' => now()->addMinutes(15)->timestamp, 'token' => $token, 'rows' => Crypt::encrypt($rows)]);

        return view('employee-import', compact('company', 'rows', 'token'));
    }

    public function store(Request $request, Company $company, EmployeeCsvImporter $importer, PfPeriodWorkflow $workflow): RedirectResponse
    {
        $this->authorizeCompany($request, $company);
        $request->validate(['token' => ['required', 'string'], 'confirmed' => ['accepted']]);
        $batch = $request->session()->get('employee_import');
        if (! $batch || $batch['company'] !== $company->id || $batch['user'] !== $request->user()->id || $batch['expires'] < now()->timestamp || ! hash_equals($batch['token'], $request->string('token')->toString())) {
            throw ValidationException::withMessages(['csv' => 'This preview has expired or was already imported. Upload the file again.']);
        }
        $batchRows = Crypt::decrypt($batch['rows']);
        $workflow->withCompanyLock($company, function (Company $lockedCompany) use ($batchRows, $importer, $workflow): void {
            $rows = $importer->validateRows($batchRows, $lockedCompany);
            foreach ($rows as $row) {
                $workflow->assertEmployeeChangeAllowed($lockedCompany, null, $row);
                $lockedCompany->employees()->create(MasterDetails::applyMasterLinks($lockedCompany, $row));
            }
        });
        $request->session()->forget('employee_import');

        return redirect()->route('employees.index', $company)->with('success', count($batchRows).' employees imported.');
    }

    private function authorizeCompany(Request $request, Company $company): void
    {
        abort_unless($company->user_id === $request->user()->id, 404);
    }
}
