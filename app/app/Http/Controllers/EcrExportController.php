<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\EcrExport;
use App\Models\PfApproval;
use App\Support\EcrFormatter;
use App\Support\PfPeriodWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EcrExportController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        abort_unless($company->user_id === $request->user()->id, 404);
        $periods = $company->pfPeriods()->whereNotNull('current_approval_id')->with('currentApproval')->orderByDesc('month')->get();
        $exports = EcrExport::whereHas('approval.period', fn ($query) => $query->where('company_id', $company->id))->with('approval.period')->latest('id')->paginate(20);

        return view('ecr-index', compact('company', 'periods', 'exports'));
    }

    public function preview(Request $request, Company $company, PfApproval $approval, EcrFormatter $formatter): View
    {
        $this->authorizeApproval($request, $company, $approval);
        $data = $request->validate(['mode' => ['nullable', 'in:test,regular']]);
        $mode = $data['mode'] ?? (($company->is_demo || ($approval->snapshot['company']['is_demo'] ?? false)) ? 'test' : 'regular');
        $validation = $formatter->validate($approval, $mode, $company->is_demo);
        $active = $approval->period->current_approval_id === $approval->id;
        $exports = $approval->exports()->latest('id')->get();

        return view('ecr-preview', compact('company', 'approval', 'mode', 'validation', 'active', 'exports'));
    }

    public function generate(Request $request, Company $company, PfApproval $approval, EcrFormatter $formatter, PfPeriodWorkflow $workflow): RedirectResponse
    {
        $this->authorizeApproval($request, $company, $approval);
        $data = $request->validate(['mode' => ['required', 'in:test,regular'], 'confirmed' => ['accepted']]);
        $export = $workflow->withCompanyLock($company, function (Company $lockedCompany) use ($approval, $formatter, $request, $data) {
            $this->assertActive($approval);
            $validation = $formatter->validate($approval, $data['mode'], $lockedCompany->is_demo);
            if (! $validation['ready']) {
                throw ValidationException::withMessages(['export' => 'Export blocked: '.implode(' | ', $validation['errors'])]);
            }
            $checksum = hash('sha256', $validation['contents']);
            $existing = $approval->exports()->where('spec_version', config('ecr.version'))->where('mode', $data['mode'])->first();
            if ($existing) {
                if ($existing->checksum !== $checksum) {
                    throw ValidationException::withMessages(['export' => 'Export output changed without a format-version change. Existing files have been preserved; review the exporter version.']);
                }

                return $existing;
            }
            $prefix = $data['mode'] === 'test' ? 'TESTONLYECR' : 'ECR';
            $filename = $prefix.$lockedCompany->id.$approval->period->month->format('Ym').'R'.$approval->revision.'.txt';
            $export = $approval->exports()->create(['created_by' => $request->user()->id, 'spec_version' => config('ecr.version'), 'mode' => $data['mode'], 'filename' => $filename, 'checksum' => $checksum, 'member_count' => count($validation['rows']), 'totals' => $validation['totals'], 'contents' => $validation['contents']]);
            $export->events()->create(['user_id' => $request->user()->id, 'action' => 'generated', 'created_at' => now()]);

            return $export;
        });

        return redirect()->route('ecr-exports.show', [$company, $approval, $export])->with('success', 'ECR text file generated locally. It has not been uploaded, filed or paid.');
    }

    public function show(Request $request, Company $company, PfApproval $approval, EcrExport $export): View
    {
        $this->authorizeApproval($request, $company, $approval);
        abort_unless($export->pf_approval_id === $approval->id, 404);
        $active = $approval->period->current_approval_id === $approval->id;
        $export->load(['events' => fn ($query) => $query->latest('id')]);

        return view('ecr-export', compact('company', 'approval', 'export', 'active'));
    }

    public function download(Request $request, Company $company, PfApproval $approval, EcrExport $export, PfPeriodWorkflow $workflow): Response
    {
        $this->authorizeApproval($request, $company, $approval);
        abort_unless($export->pf_approval_id === $approval->id, 404);
        $contents = $workflow->withCompanyLock($company, function (Company $lockedCompany) use ($approval, $export, $request): string {
            $this->assertActive($approval);
            if ($export->mode === 'regular' && ($lockedCompany->is_demo || ($approval->snapshot['company']['is_demo'] ?? false))) {
                throw ValidationException::withMessages(['export' => 'Demo data cannot be downloaded as a regular filing file.']);
            }
            $contents = $export->contents;
            if (! hash_equals($export->checksum, hash('sha256', $contents))) {
                throw ValidationException::withMessages(['export' => 'Stored file checksum verification failed. Download blocked.']);
            }
            $export->events()->create(['user_id' => $request->user()->id, 'action' => 'download_requested', 'created_at' => now()]);

            return $contents;
        });

        return response($contents, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="'.$export->filename.'"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function authorizeApproval(Request $request, Company $company, PfApproval $approval): void
    {
        abort_unless($company->user_id === $request->user()->id && $approval->period->company_id === $company->id, 404);
    }

    private function assertActive(PfApproval $approval): void
    {
        if ($approval->period()->firstOrFail()->current_approval_id !== $approval->id) {
            throw ValidationException::withMessages(['export' => 'This approval is no longer active. Approve the corrected month before generating or downloading a new file.']);
        }
    }
}
