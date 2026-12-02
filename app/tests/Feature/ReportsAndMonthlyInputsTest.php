<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\MonthlyInput;
use App\Models\User;
use Database\Seeders\DemoMonthlyInputSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndMonthlyInputsTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_register_includes_all_matches_and_correct_decimal_totals(): void
    {
        $company = Company::factory()->create();
        Employee::factory()->count(20)->create(['company_id' => $company->id, 'basic_wage' => '15000.25', 'uan' => '123456789012']);
        $this->actingAs($company->user)->get(route('reports.employees', $company))
            ->assertOk()->assertSee('300,005.00')->assertSee('********9012')->assertDontSee('123456789012');
    }

    public function test_report_filters_apply_to_both_screen_and_csv_and_neutralize_formulas(): void
    {
        $company = Company::factory()->create();
        Employee::factory()->create(['company_id' => $company->id, 'name' => '=SUM(1,2)', 'uan' => '123456789012', 'pf_member' => true]);
        Employee::factory()->create(['company_id' => $company->id, 'name' => 'Excluded Nonmember', 'pf_member' => false]);
        Employee::factory()->create(['company_id' => $company->id, 'name' => 'Excluded Leaver', 'left_on' => '2026-10-15']);
        $url = route('reports.employees', ['company' => $company, 'status' => 'active', 'pf' => 'yes']);
        $this->actingAs($company->user)->get($url)->assertOk()->assertSee('=SUM(1,2)')->assertDontSee('Excluded Nonmember')->assertDontSee('Excluded Leaver');
        $response = $this->get($url.'&format=csv')->assertOk()->assertDownload('employee-register-'.$company->id.'.csv');
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(1,2)", $csv);
        $this->assertStringContainsString('********9012', $csv);
        $this->assertStringNotContainsString('123456789012', $csv);
        $this->assertStringNotContainsString('Excluded', $csv);
    }

    public function test_other_users_cannot_access_company_reports_or_monthly_inputs(): void
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id]);
        $this->actingAs(User::factory()->create())->get(route('reports.employees', $company))->assertNotFound();
        $this->get(route('reports.employees', ['company' => $company, 'format' => 'csv']))->assertNotFound();
        $this->get(route('monthly-inputs.index', $company))->assertNotFound();
        $this->get(route('monthly-inputs.edit', [$company, $employee]))->assertNotFound();
        $this->put(route('monthly-inputs.update', [$company, $employee]), $this->inputData())->assertForbidden();
        $this->assertDatabaseCount('monthly_inputs', 0);
    }

    public function test_saving_monthly_inputs_preserves_precision_and_updates_the_same_month(): void
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id]);
        $url = route('monthly-inputs.update', [$company, $employee]);
        $this->actingAs($company->user)->put($url, $this->inputData())->assertRedirect();
        $input = $employee->monthlyInputs()->firstOrFail();
        $this->assertSame('15000.25', $input->earned_basic);
        $this->assertSame('17500.75', $input->entered_earnings);
        $this->assertSame($company->user_id, $input->updated_by);
        $this->put($url, array_replace($this->inputData(), ['paid_days' => '29.5', 'ncp_days' => 1, 'earned_basic' => '16000.00']))->assertRedirect();
        $this->assertDatabaseCount('monthly_inputs', 1);
        $this->assertSame('29.50', $input->fresh()->paid_days);
        $this->get(route('monthly-inputs.index', ['company' => $company, 'month' => '2026-10']))->assertOk()->assertSee('18,500.50');
        $this->get(route('monthly-inputs.edit', ['company' => $company, 'employee' => $employee, 'month' => '2026-10']))->assertOk()->assertSee('16000.00');
    }

    public function test_day_validation_respects_leap_years_and_rejects_invalid_amounts(): void
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id, 'joined_on' => '2024-01-01']);
        $url = route('monthly-inputs.update', [$company, $employee]);
        $this->actingAs($company->user)->put($url, array_replace($this->inputData(), ['month' => '2024-02', 'paid_days' => 28, 'ncp_days' => 2]))->assertSessionHasErrors('paid_days');
        $this->put($url, array_replace($this->inputData(), ['month' => '2024-02', 'paid_days' => 28, 'ncp_days' => 1]))->assertRedirect();
        $this->put($url, array_replace($this->inputData(), ['month' => '2026-02', 'paid_days' => 28, 'ncp_days' => 1]))->assertSessionHasErrors('paid_days');
        $this->put($url, array_replace($this->inputData(), ['earned_basic' => '-1', 'ncp_days' => '1.5', 'earned_da' => '1.234']))->assertSessionHasErrors(['earned_basic', 'ncp_days', 'earned_da']);
        $this->assertDatabaseCount('monthly_inputs', 1);
    }

    public function test_employee_employment_dates_limit_entries_and_month_roster(): void
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id, 'joined_on' => '2026-10-10', 'left_on' => '2026-10-20']);
        $url = route('monthly-inputs.update', [$company, $employee]);
        $this->actingAs($company->user)->put($url, array_replace($this->inputData(), ['paid_days' => 11, 'ncp_days' => 1]))->assertSessionHasErrors('paid_days');
        $this->put($url, array_replace($this->inputData(), ['paid_days' => 10, 'ncp_days' => 1]))->assertRedirect();
        $this->put($url, array_replace($this->inputData(), ['month' => '2026-11']))->assertSessionHasErrors('month');
        $this->get(route('monthly-inputs.index', ['company' => $company, 'month' => '2026-10']))->assertOk()->assertSee($employee->name);
        $this->get(route('monthly-inputs.index', ['company' => $company, 'month' => '2026-11']))->assertOk()->assertDontSee($employee->name);
    }

    public function test_employee_from_another_company_cannot_be_updated_through_nested_route(): void
    {
        $company = Company::factory()->create();
        $other = Company::factory()->create(['user_id' => $company->user_id]);
        $employee = Employee::factory()->create(['company_id' => $other->id]);
        $this->actingAs($company->user)->put(route('monthly-inputs.update', [$company, $employee]), $this->inputData())->assertNotFound();
        $this->assertDatabaseCount('monthly_inputs', 0);
    }

    public function test_demo_monthly_inputs_are_repeatable_and_preserve_edits(): void
    {
        $this->seed(DemoMonthlyInputSeeder::class);
        $this->assertDatabaseCount('monthly_inputs', 90);
        $input = MonthlyInput::firstOrFail();
        $input->update(['remarks' => 'Manual edit']);
        $this->seed(DemoMonthlyInputSeeder::class);
        $this->assertDatabaseCount('monthly_inputs', 90);
        $this->assertSame('Manual edit', $input->fresh()->remarks);
    }

    private function inputData(): array
    {
        return ['month' => '2026-10', 'paid_days' => '29.00', 'ncp_days' => 2, 'earned_basic' => '15000.25', 'earned_da' => '500.00', 'earned_other' => '2000.50', 'remarks' => 'Test entry'];
    }
}
