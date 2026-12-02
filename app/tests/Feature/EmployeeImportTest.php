<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\PfApproval;
use App\Models\PfPeriod;
use App\Models\User;
use App\Support\EmployeeCsvImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EmployeeImportTest extends TestCase
{
    use RefreshDatabase;

    private function csv(string $records): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('employees.csv', implode(',', EmployeeCsvImporter::HEADERS)."\r\n".$records);
    }

    public function test_preview_confirmation_and_replay_protection_preserve_text_identifiers(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->user)->get(route('employee-import.index', $company))->assertOk()->assertSee('Download CSV template');
        $this->get(route('employee-import.template', $company))->assertDownload('employee-import-template.csv');
        $response = $this->post(route('employee-import.preview', $company), ['csv' => $this->csv('001,"Asha, Sharma",Technician,000000008001,2026-01-01,,15000.25,1')]);
        $response->assertOk()->assertSee('Asha, Sharma');
        $this->assertDatabaseCount('employees', 0);
        $token = session('employee_import.token');
        $this->post(route('employee-import.store', $company), ['token' => $token, 'confirmed' => 1])->assertRedirect(route('employees.index', $company));
        $this->assertDatabaseHas('employees', ['company_id' => $company->id, 'code' => '001', 'uan' => '000000008001', 'basic_wage' => '15000.25']);
        $this->post(route('employee-import.store', $company), ['token' => $token, 'confirmed' => 1])->assertSessionHasErrors('csv');
        $this->assertDatabaseCount('employees', 1);
    }

    public function test_invalid_records_and_duplicate_codes_are_reported_without_writes(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->user)->post(route('employee-import.preview', $company), ['csv' => $this->csv("ABC,Valid,,,2026-01-01,,15000,1\nabc,Invalid,,123,wrong,,-1,yes")])->assertSessionHasErrors('record_3');
        $this->assertDatabaseCount('employees', 0);
        $this->post(route('employee-import.preview', $company), ['csv' => UploadedFile::fake()->createWithContent('bad.csv', 'wrong,headers')])->assertSessionHasErrors('csv');
    }

    public function test_confirmation_revalidates_codes_and_rolls_back_entire_batch(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->user)->post(route('employee-import.preview', $company), ['csv' => $this->csv("A,First,,,2026-01-01,,15000,1\nB,Second,,,2026-01-01,,15000,0")])->assertOk();
        $token = session('employee_import.token');
        $company->employees()->create(['code' => 'B', 'name' => 'Existing', 'joined_on' => '2026-01-01', 'basic_wage' => 100, 'pf_member' => false]);
        $this->post(route('employee-import.store', $company), ['token' => $token, 'confirmed' => 1])->assertSessionHasErrors('record_3');
        $this->assertDatabaseCount('employees', 1);
        $this->assertDatabaseMissing('employees', ['code' => 'A']);
    }

    public function test_approval_between_preview_and_confirmation_prevents_import(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->user)->post(route('employee-import.preview', $company), ['csv' => $this->csv('A,First,,,2026-01-01,,15000,1')])->assertOk();
        $token = session('employee_import.token');
        $period = PfPeriod::factory()->create(['company_id' => $company->id]);
        $approval = PfApproval::factory()->create(['pf_period_id' => $period->id]);
        $period->update(['current_approval_id' => $approval->id]);
        $this->post(route('employee-import.store', $company), ['token' => $token, 'confirmed' => 1])->assertSessionHasErrors('joined_on');
        $this->assertDatabaseCount('employees', 0);
        $this->post(route('employee-import.preview', $company), ['csv' => $this->csv('A,First,,,2026-01-01,,15000,1')])->assertSessionHasErrors('csv');
    }

    public function test_import_is_scoped_to_owner_company_and_expiration(): void
    {
        $company = Company::factory()->create();
        $this->actingAs(User::factory()->create())->get(route('employee-import.index', $company))->assertNotFound();
        $this->post(route('employee-import.preview', $company), ['csv' => $this->csv('A,First,,,2026-01-01,,15000,1')])->assertNotFound();
        $this->get(route('employee-import.template', $company))->assertNotFound();
        $this->post(route('employee-import.store', $company))->assertNotFound();
        $this->actingAs($company->user)->post(route('employee-import.preview', $company), ['csv' => $this->csv('A,First,,,2026-01-01,,15000,1')])->assertOk();
        $token = session('employee_import.token');
        $other = Company::factory()->create(['user_id' => $company->user_id]);
        $this->post(route('employee-import.store', $other), ['token' => $token, 'confirmed' => 1])->assertSessionHasErrors('csv');
        $this->travel(16)->minutes();
        $this->post(route('employee-import.store', $company), ['token' => $token, 'confirmed' => 1])->assertSessionHasErrors('csv');
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_file_limits_empty_files_and_column_counts(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->user);
        foreach (['', 'too,few', str_repeat("A,First,,,2026-01-01,,15000,1\n", 501)] as $records) {
            $this->post(route('employee-import.preview', $company), ['csv' => $this->csv($records)])->assertSessionHasErrors('csv');
        }
        $this->post(route('employee-import.preview', $company), ['csv' => UploadedFile::fake()->create('large.csv', 2049)])->assertSessionHasErrors('csv');
        $this->assertDatabaseCount('employees', 0);
    }
}
