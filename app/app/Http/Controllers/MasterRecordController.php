<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveMasterRecordRequest;
use App\Models\Company;
use App\Models\MasterRecord;
use App\Support\PfPeriodWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasterRecordController extends Controller
{
    public function index(Request $request, Company $company, string $type): View
    {
        $this->authorizeMaster($request, $company, $type);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:80'], 'status' => ['nullable', 'in:active,inactive'], 'state_id' => ['nullable', 'integer', Rule::exists('master_records', 'id')->where('company_id', $company->id)->where('type', 'state')]]);
        $query = $company->masterRecords()->where('type', $type)->with('state')->orderBy('code');
        if ($search = $filters['q'] ?? null) {
            $query->where(fn ($query) => $query->where('code', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%'));
        }
        if ($type === 'location' && ! empty($filters['state_id'])) {
            $query->where('state_id', $filters['state_id']);
        }
        if ($status = $filters['status'] ?? null) {
            $query->where('active', $status === 'active');
        }

        return view('master-records', ['company' => $company, 'type' => $type, 'records' => $query->paginate(25)->withQueryString(), 'record' => new MasterRecord(['active' => true]), 'states' => $company->masterRecords()->where('type', 'state')->orderBy('name')->get()]);
    }

    public function edit(Request $request, Company $company, string $type, MasterRecord $record): View
    {
        $this->authorizeMaster($request, $company, $type, $record);

        return view('master-record-form', ['company' => $company, 'type' => $type, 'record' => $record, 'states' => $company->masterRecords()->where('type', 'state')->orderBy('name')->get()]);
    }

    public function save(SaveMasterRecordRequest $request, Company $company, string $type, PfPeriodWorkflow $workflow, ?MasterRecord $record = null): RedirectResponse
    {
        $this->authorizeMaster($request, $company, $type, $record);
        $workflow->withCompanyLock($company, function (Company $lockedCompany) use ($request, $type, $record): void {
            if ($record) {
                $record->refresh();
            }
            $data = $request->validated();
            Validator::make($data, $request->rules())->validate();
            if ($type === 'location') {
                $state = $lockedCompany->masterRecords()->where('type', 'state')->findOrFail($data['state_id']);
                if (! $state->active && (! $record || $record->state_id !== $state->id || (! $record->active && $request->boolean('active')))) {
                    throw ValidationException::withMessages(['state_id' => 'Choose an active state before adding or reactivating this location.']);
                }
            }
            if ($type === 'state' && $record && ! $request->boolean('active') && $lockedCompany->masterRecords()->where('state_id', $record->id)->where('active', true)->exists()) {
                throw ValidationException::withMessages(['active' => 'Deactivate this state’s active locations first.']);
            }
            if ($record) {
                $record->update($data);
            } else {
                $record = new MasterRecord($data);
                $record->type = $type;
                $record->company_id = $lockedCompany->id;
                $record->save();
            }
        });

        return redirect()->route('master-records.index', [$company, $type])->with('success', config('master_lists.'.$type).' record saved.');
    }

    private function authorizeMaster(Request $request, Company $company, string $type, ?MasterRecord $record = null): void
    {
        abort_unless($company->user_id === $request->user()->id && array_key_exists($type, config('master_lists')), 404);
        if ($record) {
            abort_unless($record->company_id === $company->id && $record->type === $type, 404);
        }
    }
}
