<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\PfApproval;
use App\Models\PfPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeEditingTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $changes = []): array
    {
        return array_replace(['code' => 'EMP020', 'name' => 'Updated Employee', 'joined_on' => '2026-01-01', 'basic_wage' => '15000.25', 'pf_member' => '1'], $changes);
    }

    public function test_navigation_uses_company_employee_code_order_and_hides_missing_neighbors(): void
    {
        $company = Company::factory()->create();
        $last = Employee::factory()->create(['company_id' => $company->id, 'code' => 'EMP030', 'name' => 'Next Person']);
        $middle = Employee::factory()->create(['company_id' => $company->id, 'code' => 'EMP020']);
        $first = Employee::factory()->create(['company_id' => $company->id, 'code' => 'EMP010', 'name' => 'Previous Person']);
        Employee::factory()->create(['code' => 'EMP015', 'name' => 'Other Company Employee']);
        $response = $this->actingAs($company->user)->get(route('employees.edit', ['company' => $company, 'employee' => $middle, 'section' => 'master-section-5']));
        $response->assertOk()->assertViewHas('previousEmployee', fn ($value) => $value->is($first))->assertViewHas('nextEmployee', fn ($value) => $value->is($last));
        $response->assertSee('Previous Person')->assertSee('Next Person')->assertDontSee('Other Company Employee');
        $response->assertSee(route('employees.edit', ['company' => $company, 'employee' => $last, 'section' => 'master-section-5']), false);
        $this->get(route('employees.edit', [$company, $first]))->assertViewHas('previousEmployee', null)->assertViewHas('nextEmployee', fn ($value) => $value->is($middle));
        $this->get(route('employees.edit', [$company, $last]))->assertViewHas('nextEmployee', null);
    }

    public function test_continue_editing_saves_and_returns_to_the_employee_and_selected_section(): void
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id]);
        $url = route('employees.edit', ['company' => $company, 'employee' => $employee, 'section' => 'master-section-5']);
        $this->actingAs($company->user)->put(route('employees.update', [$company, $employee]), $this->data(['save_action' => 'continue', 'active_section' => 'master-section-5']))
            ->assertRedirect($url)->assertSessionHas('success');
        $this->assertSame('Updated Employee', $employee->fresh()->name);
        $this->get($url)->assertOk()->assertViewHas('activeSection', 'master-section-5')->assertSee('name="active_section" value="master-section-5"', false)->assertSee('Employee details saved. You can continue editing.');
    }

    public function test_save_and_close_returns_to_employee_list_with_success(): void
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id]);
        $this->actingAs($company->user)->put(route('employees.update', [$company, $employee]), $this->data(['save_action' => 'close', 'active_section' => 'master-section-1']))
            ->assertRedirect(route('employees.index', $company))->assertSessionHas('success');
        $this->assertSame('15000.25', $employee->fresh()->basic_wage);
    }

    public function test_creating_then_continuing_opens_the_saved_employee_edit_page(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->user)->get(route('employees.create', $company))->assertOk()->assertDontSee('aria-label="Employee navigation"', false);
        $response = $this->post(route('employees.store', $company), $this->data(['save_action' => 'continue', 'active_section' => 'master-section-3']));
        $employee = $company->employees()->firstOrFail();
        $response->assertRedirect(route('employees.edit', ['company' => $company, 'employee' => $employee, 'section' => 'master-section-3']));
        $this->assertDatabaseCount('employees', 1);
    }

    public function test_validation_preserves_entered_fields_and_marks_the_error_section(): void
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id]);
        $originalName = $employee->name;
        $url = route('employees.edit', ['company' => $company, 'employee' => $employee, 'section' => 'master-section-5']);
        $response = $this->actingAs($company->user)->followingRedirects()->from($url)->put(route('employees.update', [$company, $employee]), $this->data(['save_action' => 'continue', 'active_section' => 'master-section-5', 'profile' => ['email' => 'invalid-email', 'middle_name' => 'Unsaved Middle']]));
        $response->assertOk()->assertSee('Unsaved Middle')->assertSee('data-has-errors', false)->assertSee('data-unsaved="true"', false)->assertSee('name="active_section" value="master-section-5"', false)->assertSee('must be a valid email address');
        $this->assertSame($originalName, $employee->fresh()->name);
    }

    public function test_invalid_navigation_controls_are_rejected_without_changing_employee(): void
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id]);
        $this->actingAs($company->user)->put(route('employees.update', [$company, $employee]), $this->data(['save_action' => 'https://example.test', 'active_section' => 'invalid']))
            ->assertSessionHasErrors(['save_action', 'active_section']);
        $this->get(route('employees.edit', ['company' => $company, 'employee' => $employee, 'section' => ['invalid']]))->assertOk()->assertViewHas('activeSection', 'master-section-0');
    }

    public function test_both_save_options_preserve_approved_period_protection(): void
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id, 'joined_on' => '2026-01-01']);
        $period = PfPeriod::factory()->create(['company_id' => $company->id]);
        $approval = PfApproval::factory()->create(['pf_period_id' => $period->id]);
        $period->update(['current_approval_id' => $approval->id]);
        foreach (['continue', 'close'] as $action) {
            $this->actingAs($company->user)->put(route('employees.update', [$company, $employee]), $this->data(['save_action' => $action]))->assertSessionHasErrors('joined_on');
        }
        $this->assertNotSame('Updated Employee', $employee->fresh()->name);
    }
}
