<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\MonthlyInput;
use App\Models\PfCalculation;
use App\Models\User;
use Database\Seeders\DemoPfReviewSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PfReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_contributions_match_the_official_october_examples_and_preserve_the_employer_split(): void
    {
        $input = MonthlyInput::factory()->create(['earned_basic' => '25000.00']);
        $employee = $input->employee;
        $company = $employee->company;
        $url = route('pf-review.store', [$company, $employee]);
        foreach ([['10000.00', '1200.00', '833.00', '367.00', '50.00'], ['15000.00', '1800.00', '1250.00', '550.00', '75.00'], ['20000.00', '2400.00', '1666.00', '734.00', '100.00'], ['25000.00', '3000.00', '2083.00', '917.00', '125.00']] as [$wage, $ee, $eps, $epf, $edli]) {
            $this->actingAs($company->user)->post($url, array_replace($this->review(), ['epf_wages' => $wage, 'eps_wages' => $wage, 'edli_wages' => $wage]))->assertRedirect();
            $result = $input->pfCalculations()->latest('id')->firstOrFail()->result;
            $this->assertSame($ee, $result['employee_epf']);
            $this->assertSame($ee, $result['employer_total']);
            $this->assertSame($eps, $result['employer_eps']);
            $this->assertSame($epf, $result['employer_epf']);
            $this->assertSame($edli, $result['edli_estimate']);
            $this->assertSame($ee, bcadd($eps, $epf, 2));
        }
    }

    public function test_non_eps_member_allocates_the_entire_employer_share_to_epf(): void
    {
        $input = MonthlyInput::factory()->create();
        $employee = $input->employee;
        $this->actingAs($employee->company->user)->post(route('pf-review.store', [$employee->company, $employee]), array_replace($this->review(), ['eps_eligible' => 'no', 'eps_wages' => '0.00']))->assertRedirect();
        $result = $input->pfCalculations()->firstOrFail()->result;
        $this->assertSame('0.00', $result['employer_eps']);
        $this->assertSame('1800.00', $result['employer_epf']);
    }

    public function test_review_requires_explicit_confirmation_and_consistent_wages(): void
    {
        $input = MonthlyInput::factory()->create();
        $employee = $input->employee;
        $url = route('pf-review.store', [$employee->company, $employee]);
        $this->actingAs($employee->company->user)->post($url, array_replace($this->review(), ['confirmed' => '0', 'eps_eligible' => null, 'review_note' => '']))->assertSessionHasErrors(['confirmed', 'eps_eligible', 'review_note']);
        $this->post($url, array_replace($this->review(), ['epf_wages' => '25000.01']))->assertSessionHasErrors('epf_wages');
        $this->post($url, array_replace($this->review(), ['eps_wages' => '16000', 'edli_wages' => '16000']))->assertSessionHasErrors(['eps_wages', 'edli_wages']);
        $this->post($url, array_replace($this->review(), ['eps_eligible' => 'no']))->assertSessionHasErrors('eps_wages');
        $this->post($url, array_replace($this->review(), ['epf_wages' => '20000', 'eps_wages' => '20000', 'edli_wages' => '20000']))->assertSessionHasErrors('epf_wages');
        $this->assertDatabaseCount('pf_calculations', 0);
    }

    public function test_september_transition_cannot_use_the_october_profile(): void
    {
        $input = MonthlyInput::factory()->create(['month' => '2026-09-01']);
        $employee = $input->employee;
        $this->actingAs($employee->company->user)->post(route('pf-review.store', [$employee->company, $employee]), array_replace($this->review(), ['month' => '2026-09']))->assertSessionHasErrors('month');
        $this->assertDatabaseCount('pf_calculations', 0);
    }

    public function test_exclusion_records_a_reason_and_zero_contributions(): void
    {
        $input = MonthlyInput::factory()->create();
        $employee = $input->employee;
        $this->actingAs($employee->company->user)->post(route('pf-review.store', [$employee->company, $employee]), ['month' => '2026-10', 'coverage' => 'excluded', 'review_note' => 'Fictional exclusion documented for testing.', 'confirmed' => '1'])->assertRedirect();
        $snapshot = $input->pfCalculations()->firstOrFail();
        $this->assertSame('excluded', $snapshot->review['coverage']);
        $this->assertSame('0.00', $snapshot->result['employee_epf']);
        $this->assertSame('0.00', $snapshot->result['employer_total']);
    }

    public function test_changed_inputs_mark_the_saved_review_stale_without_modifying_its_snapshot(): void
    {
        $input = MonthlyInput::factory()->create();
        $employee = $input->employee;
        $company = $employee->company;
        $url = route('pf-review.store', [$company, $employee]);
        $this->actingAs($company->user)->post($url, $this->review())->assertRedirect();
        $this->post($url, $this->review())->assertRedirect();
        $this->assertDatabaseCount('pf_calculations', 1);
        $snapshot = $input->pfCalculations()->firstOrFail();
        $this->get(route('pf-review.index', ['company' => $company, 'month' => '2026-10']))->assertOk()->assertSee('Current')->assertSee('1,800.00');
        $input->update(['earned_basic' => '12345.67']);
        $this->get(route('pf-review.index', ['company' => $company, 'month' => '2026-10']))->assertOk()->assertSee('Stale — review again')->assertDontSee('1,800.00');
        $this->assertSame('15000.50', $snapshot->fresh()->source_snapshot['input']['earned_basic']);
        $this->post($url, array_replace($this->review(), ['epf_wages' => '12000.00', 'eps_wages' => '12000.00', 'edli_wages' => '12000.00']))->assertRedirect();
        $this->assertDatabaseCount('pf_calculations', 2);
        $this->get(route('pf-review.edit', ['company' => $company, 'employee' => $employee, 'month' => '2026-10']))->assertOk()->assertSee('Saved calculation history');
    }

    public function test_master_or_rule_changes_invalidate_existing_reviews(): void
    {
        $snapshot = PfCalculation::factory()->create();
        $input = $snapshot->monthlyInput;
        $company = $input->employee->company;
        $url = route('pf-review.index', ['company' => $company, 'month' => '2026-10']);
        $this->actingAs($company->user)->get($url)->assertOk()->assertSee('Current');
        config(['pf.version' => 'a-new-reviewed-rule-version']);
        $this->get($url)->assertOk()->assertSee('Stale — review again');
        config(['pf.version' => $snapshot->rule_version]);
        $input->employee->update(['pf_member' => false]);
        $this->get($url)->assertOk()->assertSee('Stale — review again');
    }

    public function test_company_and_nested_employee_scope_are_enforced(): void
    {
        $input = MonthlyInput::factory()->create();
        $employee = $input->employee;
        $company = $employee->company;
        $other = Company::factory()->create(['user_id' => $company->user_id]);
        $this->actingAs(User::factory()->create())->get(route('pf-review.index', $company))->assertNotFound();
        $this->post(route('pf-review.store', [$company, $employee]), $this->review())->assertForbidden();
        $this->actingAs($company->user)->post(route('pf-review.store', [$other, $employee]), $this->review())->assertNotFound();
        $this->assertDatabaseCount('pf_calculations', 0);
    }

    public function test_calculation_is_unavailable_without_monthly_inputs(): void
    {
        $employee = Employee::factory()->create();
        $company = $employee->company;
        $this->actingAs($company->user)->get(route('pf-review.index', ['company' => $company, 'month' => '2026-10']))->assertOk()->assertSee('Inputs missing');
        $this->post(route('pf-review.store', [$company, $employee]), $this->review())->assertNotFound();
    }

    public function test_saved_snapshot_cannot_be_overwritten(): void
    {
        $snapshot = PfCalculation::factory()->create();
        $this->expectException(\LogicException::class);
        $snapshot->update(['rule_version' => 'overwrite']);
    }

    public function test_demo_review_snapshots_do_not_duplicate_on_rerun(): void
    {
        $this->seed(DemoPfReviewSeeder::class);
        $this->assertDatabaseCount('pf_calculations', 18);
        $this->seed(DemoPfReviewSeeder::class);
        $this->assertDatabaseCount('pf_calculations', 18);
    }

    private function review(): array
    {
        return ['month' => '2026-10', 'coverage' => 'member', 'eps_eligible' => 'yes', 'epf_wages' => '15000.00', 'eps_wages' => '15000.00', 'edli_wages' => '15000.00', 'review_note' => 'Reviewed standard capped wage bases and confirmed eligibility.', 'confirmed' => '1'];
    }
}
