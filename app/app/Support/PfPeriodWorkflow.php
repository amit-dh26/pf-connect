<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Employee;
use App\Models\MonthlyInput;
use App\Models\PfApproval;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PfPeriodWorkflow
{
    public function __construct(private PfCalculator $calculator) {}

    public function withCompanyLock(Company $company, Closure $callback): mixed
    {
        return DB::transaction(function () use ($company, $callback) {
            $lockedCompany = Company::whereKey($company->id)->lockForUpdate()->firstOrFail();

            return $callback($lockedCompany);
        }, 3);
    }

    public function assertOpen(Company $company, string $month): void
    {
        if ($company->pfPeriods()->where('month', $month)->whereNotNull('current_approval_id')->exists()) {
            throw ValidationException::withMessages(['month' => 'This PF month is approved and locked. Reopen it with a reason before changing inputs or PF reviews.']);
        }
    }

    public function assertEmployeeChangeAllowed(Company $company, ?Employee $employee, array $proposed): void
    {
        foreach ($company->pfPeriods()->whereNotNull('current_approval_id')->get() as $period) {
            $start = CarbonImmutable::parse($period->month);
            $oldOverlap = $employee && $this->overlaps($start, $employee->joined_on->format('Y-m-d'), $employee->left_on?->format('Y-m-d'));
            if ($oldOverlap || $this->overlaps($start, $proposed['joined_on'], $proposed['left_on'] ?? null)) {
                throw ValidationException::withMessages(['joined_on' => 'This employee change affects the approved PF month '.$start->format('F Y').'. Reopen that month first.']);
            }
        }
    }

    private function overlaps(CarbonImmutable $month, string $joined, ?string $left): bool
    {
        return $joined <= $month->endOfMonth()->format('Y-m-d') && (! $left || $left >= $month->format('Y-m-d'));
    }

    public function preview(Company $company, CarbonImmutable $month): array
    {
        $blockers = [];
        if ($month->lt(config('pf.first_month'))) {
            $blockers[] = 'The calculation profile does not support this month.';
        }
        $employees = $company->employees()->whereDate('joined_on', '<=', $month->endOfMonth())->where(function ($query) use ($month) {
            $query->whereNull('left_on')->orWhereDate('left_on', '>=', $month);
        })->with(['monthlyInputs' => fn ($query) => $query->where('month', $month->format('Y-m-d'))->with(['pfCalculations' => fn ($query) => $query->latest('id')])])->orderBy('id')->get();
        if ($employees->isEmpty()) {
            $blockers[] = 'There are no employees in this month’s employment roster.';
        }
        if (MonthlyInput::whereHas('employee', fn ($query) => $query->where('company_id', $company->id))->where('month', $month->format('Y-m-d'))->whereNotIn('employee_id', $employees->modelKeys())->exists()) {
            $blockers[] = 'Monthly inputs exist outside the current employment roster. Correct the employment dates or inputs before approval.';
        }
        $rows = [];
        $totals = array_fill_keys(['employee_epf', 'employer_total', 'employer_epf', 'employer_eps', 'edli_estimate'], '0.00');
        foreach ($employees as $employee) {
            $input = $employee->monthlyInputs->first();
            $calculation = $input?->pfCalculations->first();
            $problems = [];
            if (! $input) {
                $problems[] = 'Monthly inputs missing';
            } else {
                $input->setRelation('employee', $employee);
                $from = $month->max($employee->joined_on);
                $to = $month->endOfMonth()->startOfDay();
                if ($employee->left_on) {
                    $to = $to->min($employee->left_on);
                }
                $available = (int) $from->diffInDays($to) + 1;
                if (bccomp(bcadd($input->paid_days, (string) $input->ncp_days, 2), (string) $available, 2) !== 0) {
                    $problems[] = 'Paid + NCP days must account for all '.$available.' employed calendar days';
                }
                if (! $calculation) {
                    $problems[] = 'PF review missing';
                } elseif ($calculation->source_hash !== $this->calculator->fingerprint($input)) {
                    $problems[] = 'PF review is stale';
                }
            }
            $ready = $problems === [];
            if ($ready) {
                foreach (array_keys($totals) as $key) {
                    $totals[$key] = bcadd($totals[$key], $calculation->result[$key], 2);
                }
            } else {
                $blockers[] = $employee->code.': '.implode('; ', $problems);
            }
            $rows[] = ['employee_id' => $employee->id, 'code' => $employee->code, 'name' => $employee->name, 'ready' => $ready, 'problems' => $problems, 'calculation_id' => $calculation?->id, 'source' => $calculation?->source_snapshot, 'review' => $calculation?->review, 'result' => $calculation?->result, 'ecr' => $input?->only(['ecr_gross_wages', 'ecr_refund_advances'])];
        }
        $companySnapshot = $company->only(['id', 'code', 'name', 'pf_code', 'city', 'address', 'is_demo']);
        $period = $company->pfPeriods()->where('month', $month->format('Y-m-d'))->first();
        $lifecycle = $period ? (int) $period->events()->max('id') : 0;
        $fingerprint = hash('sha256', json_encode(['company' => $companySnapshot, 'month' => $month->format('Y-m-d'), 'rules' => config('pf'), 'lifecycle' => $lifecycle, 'rows' => $rows, 'blockers' => $blockers], JSON_THROW_ON_ERROR));

        return ['company' => $companySnapshot, 'month' => $month->format('Y-m-d'), 'rows' => $rows, 'totals' => $totals, 'blockers' => $blockers, 'fingerprint' => $fingerprint, 'ready' => $blockers === []];
    }

    public function approve(Company $company, CarbonImmutable $month, User $actor, string $fingerprint, string $note): PfApproval
    {
        return $this->withCompanyLock($company, function (Company $lockedCompany) use ($month, $actor, $fingerprint, $note) {
            $period = $lockedCompany->pfPeriods()->firstOrCreate(['month' => $month->format('Y-m-d')]);
            if ($period->current_approval_id) {
                $approval = $period->currentApproval;
                if (hash_equals($approval->snapshot['fingerprint'], $fingerprint)) {
                    return $approval;
                }
                throw ValidationException::withMessages(['approval' => 'This month is already approved. Open its saved approval or reopen the month before making changes.']);
            }
            $preview = $this->preview($lockedCompany, $month);
            if (! $preview['ready']) {
                throw ValidationException::withMessages(['approval' => 'Approval is blocked: '.implode(' | ', $preview['blockers'])]);
            }
            if (! hash_equals($preview['fingerprint'], $fingerprint)) {
                throw ValidationException::withMessages(['approval' => 'The review changed after this page was opened. Reload and check the latest values before approving.']);
            }
            $snapshot = $preview;
            $snapshot['approved_by'] = $actor->only(['id', 'name']);
            $snapshot['rules'] = config('pf');
            $approval = $period->approvals()->create(['revision' => ((int) $period->approvals()->max('revision')) + 1, 'approved_by' => $actor->id, 'note' => $note, 'snapshot' => $snapshot]);
            $period->update(['current_approval_id' => $approval->id]);
            $period->events()->create(['pf_approval_id' => $approval->id, 'user_id' => $actor->id, 'action' => 'approved', 'reason' => $note, 'created_at' => now()]);

            return $approval;
        });
    }

    public function reopen(Company $company, CarbonImmutable $month, User $actor, int $approvalId, string $reason): void
    {
        $this->withCompanyLock($company, function (Company $lockedCompany) use ($month, $actor, $approvalId, $reason): void {
            $period = $lockedCompany->pfPeriods()->where('month', $month->format('Y-m-d'))->first();
            if (! $period || $period->current_approval_id !== $approvalId) {
                throw ValidationException::withMessages(['approval' => 'The active approval changed or this month is already open. Reload the page.']);
            }
            $period->events()->create(['pf_approval_id' => $approvalId, 'user_id' => $actor->id, 'action' => 'reopened', 'reason' => $reason, 'created_at' => now()]);
            $period->update(['current_approval_id' => null]);
        });
    }
}
