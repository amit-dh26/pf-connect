<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\PfApproval;
use App\Support\PfPeriodWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PfApprovalController extends Controller
{
    public function index(Request $request, Company $company, PfPeriodWorkflow $workflow): View
    {
        $this->authorizeCompany($request, $company);
        $month = $this->month($request);
        $preview = $workflow->preview($company, $month);
        $period = $company->pfPeriods()->where('month', $month->format('Y-m-d'))->with(['currentApproval', 'approvals' => fn ($query) => $query->latest('revision'), 'events' => fn ($query) => $query->latest('id')])->first();

        return view('pf-approval', compact('company', 'month', 'preview', 'period'));
    }

    public function approve(Request $request, Company $company, PfPeriodWorkflow $workflow): RedirectResponse
    {
        $this->authorizeCompany($request, $company);
        $data = $request->validate(['month' => ['required', 'date_format:Y-m', 'regex:/^20\d{2}-\d{2}$/'], 'fingerprint' => ['required', 'string', 'size:64'], 'note' => ['required', 'string', 'min:10', 'max:1000'], 'confirmed' => ['accepted']]);
        $approval = $workflow->approve($company, $this->month($request), $request->user(), $data['fingerprint'], $data['note']);

        return redirect()->route('pf-approvals.show', [$company, $approval])->with('success', 'PF review month approved and locked. The saved snapshot is available below.');
    }

    public function reopen(Request $request, Company $company, PfPeriodWorkflow $workflow): RedirectResponse
    {
        $this->authorizeCompany($request, $company);
        $data = $request->validate(['month' => ['required', 'date_format:Y-m', 'regex:/^20\d{2}-\d{2}$/'], 'approval_id' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'min:10', 'max:1000']]);
        $workflow->reopen($company, $this->month($request), $request->user(), (int) $data['approval_id'], $data['reason']);

        return redirect()->route('pf-approvals.index', ['company' => $company, 'month' => $data['month']])->with('success', 'The PF review month is open for correction. The earlier approval snapshot and reopening reason have been retained.');
    }

    public function show(Request $request, Company $company, PfApproval $approval): View
    {
        $this->authorizeCompany($request, $company);
        abort_unless($approval->period->company_id === $company->id, 404);

        return view('pf-approval-snapshot', compact('company', 'approval'));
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
