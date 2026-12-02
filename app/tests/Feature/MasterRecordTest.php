<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\MasterRecord;
use App\Models\PfApproval;
use App\Models\PfPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class MasterRecordTest extends TestCase
{
    use RefreshDatabase;

    private function employeeData(array $extra = []): array
    {
        return array_replace(['code' => 'E001', 'name' => 'Fictional Person', 'joined_on' => '2026-01-01', 'basic_wage' => '15000', 'pf_member' => '1'], $extra);
    }

    public function test_new_company_form_does_not_require_company_master_links(): void
    {
        $this->actingAs(User::factory()->create())->get(route('companies.create'))
            ->assertOk()->assertSee('Add a company')->assertDontSee('Manage state master');
    }

    public function test_master_selector_handles_a_company_without_an_id(): void
    {
        $this->view('master-location-select', ['model' => new Company, 'kind' => 'company', 'errors' => new ViewErrorBag])
            ->assertSee('Save the company first')->assertDontSee('href=');
    }

    public function test_all_reference_master_lists_are_available_and_records_can_be_edited(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->user);
        foreach (config('master_lists') as $type => $label) {
            $this->get(route('master-records.index', [$company, $type]))->assertOk()->assertSee($label);
            $data = ['code' => 'CODE1', 'name' => 'Fictional '.$type, 'active' => 1];
            if ($type === 'location') {
                $data['state_id'] = $company->masterRecords()->where('type', 'state')->firstOrFail()->id;
            }
            $this->post(route('master-records.store', [$company, $type]), $data)->assertRedirect();
            $record = $company->masterRecords()->where('type', $type)->firstOrFail();
            $this->get(route('master-records.edit', [$company, $type, $record]))->assertOk()->assertSee('Record ID: '.$record->id);
            $this->put(route('master-records.update', [$company, $type, $record]), array_replace($data, ['name' => 'Updated '.$type]))->assertRedirect();
            $this->assertSame('Updated '.$type, $record->fresh()->name);
            $this->post(route('master-records.store', [$company, $type]), $data)->assertSessionHasErrors('code');
        }
    }

    public function test_master_access_and_links_are_company_and_type_scoped(): void
    {
        $company = Company::factory()->create();
        $foreign = MasterRecord::factory()->create();
        $this->actingAs($company->user)->get(route('master-records.index', [$foreign->company, 'state']))->assertNotFound();
        $this->get(route('master-records.edit', [$company, 'state', $foreign]))->assertNotFound();
        $this->get(route('master-records.index', [$company, 'unknown']))->assertNotFound();
        $state = MasterRecord::factory()->create(['company_id' => $company->id]);
        $this->get(route('master-records.edit', [$company, 'location', $state]))->assertNotFound();
        $this->post(route('master-records.store', [$company, 'location']), ['code' => 'LOC', 'name' => 'Site', 'state_id' => $foreign->id, 'active' => 1])->assertSessionHasErrors('state_id');
        $this->post(route('employees.store', $company), $this->employeeData(['location_id' => $foreign->id]))->assertSessionHasErrors('location_id');
        $this->post(route('employees.store', $company), $this->employeeData(['profile' => ['designation_master_id' => $state->id]]))->assertSessionHasErrors('profile.designation_master_id');
    }

    public function test_locations_and_company_state_links_preserve_inactive_history(): void
    {
        $company = Company::factory()->create();
        $state = MasterRecord::factory()->create(['company_id' => $company->id]);
        $location = MasterRecord::factory()->create(['company_id' => $company->id, 'type' => 'location', 'state_id' => $state->id, 'name' => 'Site A']);
        $this->actingAs($company->user)->put(route('companies.update', $company), ['code' => $company->code, 'name' => $company->name, 'state_id' => $state->id])->assertRedirect();
        $this->post(route('employees.store', $company), $this->employeeData(['location_id' => $location->id]))->assertRedirect();
        $employee = $company->employees()->firstOrFail();
        $this->assertSame('Site A', $employee->profile['location']);
        $this->put(route('master-records.update', [$company, 'state', $state]), ['code' => $state->code, 'name' => $state->name, 'active' => 0])->assertSessionHasErrors('active');
        $this->put(route('master-records.update', [$company, 'location', $location]), ['code' => $location->code, 'name' => $location->name, 'active' => 0, 'state_id' => $state->id])->assertRedirect();
        $this->put(route('employees.update', [$company, $employee]), $this->employeeData(['location_id' => $location->id]))->assertRedirect();
        $this->post(route('employees.store', $company), $this->employeeData(['code' => 'E002', 'location_id' => $location->id]))->assertSessionHasErrors('location_id');
        $this->assertDatabaseCount('employees', 1);
        $this->assertSame($state->id, $company->fresh()->state_id);
    }

    public function test_employee_lookup_links_preserve_existing_text_and_respect_pf_locks(): void
    {
        $company = Company::factory()->create();
        $designation = MasterRecord::factory()->create(['company_id' => $company->id, 'type' => 'designation', 'name' => 'Technician']);
        $this->actingAs($company->user)->post(route('employees.store', $company), $this->employeeData(['designation' => 'Old text', 'profile' => ['designation_master_id' => $designation->id]]))->assertRedirect();
        $employee = $company->employees()->firstOrFail();
        $this->assertSame('Technician', $employee->designation);
        $this->get(route('employees.edit', [$company, $employee]))->assertOk()->assertSee('Technician')->assertSee('Location / City');
        $period = PfPeriod::factory()->create(['company_id' => $company->id]);
        $approval = PfApproval::factory()->create(['pf_period_id' => $period->id]);
        $period->update(['current_approval_id' => $approval->id]);
        $this->put(route('employees.update', [$company, $employee]), $this->employeeData(['profile' => ['designation_master_id' => null]]))->assertSessionHasErrors('joined_on');
        $this->assertSame('Technician', $employee->fresh()->designation);
    }

    public function test_location_filters_and_csv_totals_match_without_exposing_full_uan(): void
    {
        $company = Company::factory()->create();
        $state = MasterRecord::factory()->create(['company_id' => $company->id, 'name' => 'Fictional State']);
        $location = MasterRecord::factory()->create(['company_id' => $company->id, 'type' => 'location', 'name' => 'Fictional Site', 'state_id' => $state->id]);
        Employee::factory()->create(['company_id' => $company->id, 'name' => 'Selected Person', 'location_id' => $location->id, 'uan' => '123456789012', 'basic_wage' => '15000.25']);
        Employee::factory()->create(['company_id' => $company->id, 'name' => 'Other Person', 'basic_wage' => '30000']);
        $url = route('reports.employees', ['company' => $company, 'location_id' => $location->id, 'state_id' => $state->id]);
        $this->actingAs($company->user)->get($url)->assertOk()->assertSee('Selected Person')->assertDontSee('Other Person')->assertSee('15,000.25')->assertDontSee('123456789012');
        $csv = $this->get($url.'&format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Fictional Site', $csv);
        $this->assertStringContainsString('Fictional State', $csv);
        $this->assertStringNotContainsString('Other Person', $csv);
        $this->assertStringNotContainsString('123456789012', $csv);
        $foreign = MasterRecord::factory()->create();
        $this->get(route('reports.employees', ['company' => $company, 'state_id' => $foreign->id]))->assertSessionHasErrors('state_id');
    }

    public function test_csv_rechecks_master_activation_at_confirmation(): void
    {
        $company = Company::factory()->create();
        $state = MasterRecord::factory()->create(['company_id' => $company->id]);
        $location = MasterRecord::factory()->create(['company_id' => $company->id, 'type' => 'location', 'state_id' => $state->id]);
        $company->update(['state_id' => $state->id]);
        $content = "code,name,designation,uan,joined_on,left_on,basic_wage,pf_member,location_id\nE001,Person,,,2026-01-01,,15000,1,".$location->id;
        $this->actingAs($company->user)->post(route('employee-import.preview', $company), ['csv' => UploadedFile::fake()->createWithContent('staff.csv', $content)])->assertOk();
        $token = session('employee_import.token');
        $location->update(['active' => false]);
        $this->post(route('employee-import.store', $company), ['token' => $token, 'confirmed' => 1])->assertSessionHasErrors('record_2');
        $this->assertDatabaseCount('employees', 0);
    }
}
