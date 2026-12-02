<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\MonthlyInput;
use App\Models\PfApproval;
use App\Models\PfCalculation;
use App\Models\PfPeriod;
use App\Models\User;
use App\Support\PfPeriodWorkflow;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoPfApprovalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PfApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_pf_month_can_be_approved_and_printed_from_a_frozen_snapshot(): void
    {
        [$company, $employee, $input] = $this->readyCompany();
        $this->actingAs($company->user)->get(route('pf-approvals.index', ['company' => $company, 'month' => '2026-10']))->assertOk()->assertSee('All roster entries have complete attendance');
        $payload = $this->approvalData($company);
        $this->post(route('pf-approvals.approve', $company), $payload)->assertRedirect();
        $approval = PfApproval::firstOrFail();
        $this->assertSame($approval->id, PfPeriod::firstOrFail()->current_approval_id);
        $this->assertSame('1800.00', $approval->snapshot['totals']['employee_epf']);
        $this->assertSame($employee->name, $approval->snapshot['rows'][0]['name']);
        $this->assertSame($company->user_id, $approval->approved_by);
        $this->get(route('pf-approvals.show', [$company, $approval]))->assertOk()->assertSee('Current approved revision')->assertSee('1,800.00');
        $this->get(route('monthly-inputs.edit', ['company' => $company, 'employee' => $employee, 'month' => '2026-10']))->assertOk()->assertSee('approved and locked');
        $this->assertDatabaseHas('pf_period_events', ['action' => 'approved', 'pf_approval_id' => $approval->id, 'user_id' => $company->user_id]);
        $company->update(['name' => 'A later company name']);
        $this->get(route('pf-approvals.show', [$company, $approval]))->assertSee($approval->snapshot['company']['name']);
        $this->assertSame($input->paid_days, $approval->snapshot['rows'][0]['source']['input']['paid_days']);
    }

    public function test_approval_rejects_missing_inputs_missing_reviews_stale_reviews_and_incomplete_days(): void
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id]);
        $this->actingAs($company->user)->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertSessionHasErrors('approval');
        $input = MonthlyInput::factory()->create(['employee_id' => $employee->id]);
        $this->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertSessionHasErrors('approval');
        PfCalculation::factory()->create(['monthly_input_id' => $input->id]);
        $input->update(['earned_da' => '600.00']);
        $this->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertSessionHasErrors('approval');
        $input->update(['paid_days' => '20.00']);
        PfCalculation::factory()->create(['monthly_input_id' => $input->id]);
        $this->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertSessionHasErrors('approval');
        $this->assertDatabaseCount('pf_approvals', 0);
        $this->assertDatabaseCount('pf_period_events', 0);
    }

    public function test_empty_roster_cannot_be_approved_and_confirmation_is_required(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->user)->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertSessionHasErrors('approval');
        [$company] = $this->readyCompany();
        $this->actingAs($company->user)->post(route('pf-approvals.approve', $company), array_replace($this->approvalData($company), ['confirmed' => '0', 'note' => '']))->assertSessionHasErrors(['confirmed', 'note']);
        $this->assertDatabaseCount('pf_approvals', 0);
    }

    public function test_repeated_submission_does_not_create_another_approval_or_event(): void
    {
        [$company] = $this->readyCompany();
        $payload = $this->approvalData($company);
        $this->actingAs($company->user)->post(route('pf-approvals.approve', $company), $payload)->assertRedirect();
        $this->post(route('pf-approvals.approve', $company), $payload)->assertRedirect();
        $this->assertDatabaseCount('pf_approvals', 1);
        $this->assertDatabaseCount('pf_period_events', 1);
    }

    public function test_a_changed_review_requires_the_owner_to_reload_before_approval(): void
    {
        [$company, $employee, $input] = $this->readyCompany();
        $payload = $this->approvalData($company);
        PfCalculation::factory()->create(['monthly_input_id' => $input->id]);
        $this->actingAs($company->user)->post(route('pf-approvals.approve', $company), $payload)->assertSessionHasErrors('approval');
        $this->assertDatabaseCount('pf_approvals', 0);
    }

    public function test_approved_month_rejects_monthly_and_pf_review_edits(): void
    {
        [$company, $employee, $input] = $this->readyCompany();
        $this->actingAs($company->user)->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertRedirect();
        $this->put(route('monthly-inputs.update', [$company, $employee]), $this->monthlyData())->assertSessionHasErrors('month');
        $this->post(route('pf-review.store', [$company, $employee]), $this->reviewData())->assertSessionHasErrors('month');
        $this->assertSame('15000.50', $input->fresh()->earned_basic);
        $this->assertDatabaseCount('pf_calculations', 1);
    }

    public function test_backdated_employee_creation_or_edit_cannot_change_an_approved_roster(): void
    {
        [$company, $employee] = $this->readyCompany();
        $this->actingAs($company->user)->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertRedirect();
        $this->post(route('employees.store', $company), $this->employeeData())->assertSessionHasErrors('joined_on');
        $this->put(route('employees.update', [$company, $employee]), array_replace($this->employeeData(), ['joined_on' => '2026-11-01']))->assertSessionHasErrors('joined_on');
        $this->post(route('employees.store', $company), array_replace($this->employeeData(), ['joined_on' => '2026-11-01']))->assertRedirect();
        $this->assertSame(2, $company->employees()->count());
    }

    public function test_reopening_keeps_history_and_new_approval_creates_a_new_revision(): void
    {
        [$company, $employee] = $this->readyCompany();
        $this->actingAs($company->user)->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertRedirect();
        $original = PfApproval::firstOrFail();
        $this->post(route('pf-approvals.reopen', $company), ['month' => '2026-10', 'approval_id' => $original->id, 'reason' => 'Correct the earned basic wage entry.'])->assertRedirect();
        $this->assertNull(PfPeriod::firstOrFail()->current_approval_id);
        $this->get(route('pf-approvals.show', [$company, $original]))->assertOk()->assertSee('Historical approval');
        $this->put(route('monthly-inputs.update', [$company, $employee]), $this->monthlyData())->assertRedirect();
        $this->post(route('pf-review.store', [$company, $employee]), $this->reviewData())->assertRedirect();
        $this->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertRedirect();
        $this->assertDatabaseCount('pf_approvals', 2);
        $this->assertDatabaseCount('pf_period_events', 3);
        $latest = PfApproval::latest('id')->firstOrFail();
        $this->assertSame(2, $latest->revision);
        $this->assertSame('15000.50', $original->fresh()->snapshot['rows'][0]['source']['input']['earned_basic']);
        $this->assertSame('16000.00', $latest->snapshot['rows'][0]['source']['input']['earned_basic']);
        $this->get(route('pf-approvals.index', ['company' => $company, 'month' => '2026-10']))->assertOk()->assertSee('Correct the earned basic wage entry.');
    }

    public function test_a_delayed_old_approval_submission_cannot_relock_a_reopened_month(): void
    {
        [$company] = $this->readyCompany();
        $payload = $this->approvalData($company);
        $this->actingAs($company->user)->post(route('pf-approvals.approve', $company), $payload)->assertRedirect();
        $approval = PfApproval::firstOrFail();
        $this->post(route('pf-approvals.reopen', $company), ['month' => '2026-10', 'approval_id' => $approval->id, 'reason' => 'Reopen to examine the previous review again.'])->assertRedirect();
        $this->post(route('pf-approvals.approve', $company), $payload)->assertSessionHasErrors('approval');
        $this->assertNull(PfPeriod::firstOrFail()->current_approval_id);
        $this->assertDatabaseCount('pf_approvals', 1);
    }

    public function test_reopening_requires_a_reason_and_the_current_approval_identifier(): void
    {
        [$company] = $this->readyCompany();
        $this->actingAs($company->user)->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertRedirect();
        $approval = PfApproval::firstOrFail();
        $this->post(route('pf-approvals.reopen', $company), ['month' => '2026-10', 'approval_id' => $approval->id, 'reason' => ''])->assertSessionHasErrors('reason');
        $this->post(route('pf-approvals.reopen', $company), ['month' => '2026-10', 'approval_id' => $approval->id + 1, 'reason' => 'This request used a stale approval id.'])->assertSessionHasErrors('approval');
        $this->assertSame($approval->id, PfPeriod::firstOrFail()->current_approval_id);
        $this->assertDatabaseCount('pf_period_events', 1);
    }

    public function test_other_accounts_and_companies_cannot_read_approve_or_reopen_the_period(): void
    {
        [$company] = $this->readyCompany();
        $this->actingAs($company->user)->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertRedirect();
        $approval = PfApproval::firstOrFail();
        $other = Company::factory()->create(['user_id' => $company->user_id]);
        $this->get(route('pf-approvals.show', [$other, $approval]))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('pf-approvals.index', $company))->assertNotFound();
        $this->get(route('pf-approvals.show', [$company, $approval]))->assertNotFound();
        $this->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertNotFound();
        $this->post(route('pf-approvals.reopen', $company), ['month' => '2026-10', 'approval_id' => $approval->id, 'reason' => 'Unauthorized attempt to reopen this month.'])->assertNotFound();
    }

    public function test_orphan_monthly_inputs_cannot_be_silently_left_out_of_approval(): void
    {
        [$company, $employee] = $this->readyCompany();
        $employee->update(['left_on' => '2026-09-30']);
        $this->actingAs($company->user)->get(route('pf-approvals.index', ['company' => $company, 'month' => '2026-10']))->assertOk()->assertSee('Monthly inputs exist outside');
        $this->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertSessionHasErrors('approval');
    }

    public function test_approval_snapshot_cannot_be_overwritten(): void
    {
        $approval = PfApproval::factory()->create();
        $this->expectException(\LogicException::class);
        $approval->update(['note' => 'Replace history']);
    }

    public function test_demo_approval_company_is_ready_and_reruns_do_not_unlock_or_duplicate_it(): void
    {
        $this->seed(DemoPfApprovalSeeder::class);
        $user = User::where('email', 'demo@pfconnect.test')->firstOrFail();
        $company = $user->companies()->where('code', 'DEMO-APP')->firstOrFail();
        $this->assertTrue(app(PfPeriodWorkflow::class)->preview($company, CarbonImmutable::parse('2026-10-01'))['ready']);
        $this->actingAs($user)->post(route('pf-approvals.approve', $company), $this->approvalData($company))->assertRedirect();
        $approvalId = $company->pfPeriods()->firstOrFail()->current_approval_id;
        $this->seed(DemoPfApprovalSeeder::class);
        $this->assertSame($approvalId, $company->pfPeriods()->firstOrFail()->current_approval_id);
        $this->assertSame(3, $company->employees()->count());
        $this->assertDatabaseCount('pf_approvals', 1);
    }

    private function readyCompany(): array
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id]);
        $input = MonthlyInput::factory()->create(['employee_id' => $employee->id, 'updated_by' => $company->user_id]);
        PfCalculation::factory()->create(['monthly_input_id' => $input->id]);

        return [$company, $employee, $input];
    }

    private function approvalData(Company $company): array
    {
        $preview = app(PfPeriodWorkflow::class)->preview($company, CarbonImmutable::parse('2026-10-01'));

        return ['month' => '2026-10', 'fingerprint' => $preview['fingerprint'], 'note' => 'All PF review amounts have been checked for this month.', 'confirmed' => '1'];
    }

    private function monthlyData(): array
    {
        return ['month' => '2026-10', 'paid_days' => '29', 'ncp_days' => 2, 'earned_basic' => '16000.00', 'earned_da' => '500.00', 'earned_other' => '1000.00'];
    }

    private function reviewData(): array
    {
        return ['month' => '2026-10', 'coverage' => 'member', 'eps_eligible' => 'yes', 'epf_wages' => '15000.00', 'eps_wages' => '15000.00', 'edli_wages' => '15000.00', 'review_note' => 'Reviewed standard capped wage bases and confirmed eligibility.', 'confirmed' => '1'];
    }

    private function employeeData(): array
    {
        return ['code' => 'NEW001', 'name' => 'Test New Employee', 'joined_on' => '2026-10-01', 'basic_wage' => '15000.00', 'pf_member' => '1'];
    }
}
