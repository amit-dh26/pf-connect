<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\MonthlyInput;
use App\Models\PfApproval;
use App\Models\PfPeriod;
use App\Models\User;
use App\Support\MasterDetails;
use App\Support\PfCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MasterDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function employeeData(array $profile = []): array
    {
        return ['code' => 'NEW001', 'name' => 'Fictional Person', 'joined_on' => '2026-01-01', 'left_on' => null, 'basic_wage' => '15000.00', 'pf_member' => '1', 'profile' => $profile];
    }

    public function test_company_reference_sections_save_and_reload(): void
    {
        $user = User::factory()->create();
        $data = ['code' => 'MASTER', 'name' => 'Fictional Company', 'pf_code' => 'MH/DEMO/001', 'profile' => ['salary_type' => 'direct', 'postal_code' => '400097', 'owner_name' => 'Fictional Owner', 'pf_covered' => '1', 'pf_contribution_rate' => '12.00', 'pf_coverage_date' => '2005-08-01', 'pt_covered' => '1', 'lwf_covered' => '0', 'trust_name' => 'Sample Trust', 'authorized_person' => 'Sample Director', 'leave_period_from' => '4', 'leave_period_to' => '3']];
        $this->actingAs($user)->post(route('companies.store'), $data)->assertRedirect();
        $company = $user->companies()->firstOrFail();
        $this->assertSame('Sample Director', $company->profile['authorized_person']);
        $this->get(route('companies.edit', $company))->assertOk()->assertSee('Sample Director')->assertSee('Prof Tax / LWF')->assertSee('Exemptions');
        $this->put(route('companies.update', $company), ['code' => 'MASTER', 'name' => 'Renamed'])->assertRedirect();
        $this->assertSame('Sample Director', $company->fresh()->profile['authorized_person']);
        $this->put(route('companies.update', $company), ['code' => 'MASTER', 'name' => 'Renamed', 'profile' => ['pf_contribution_rate' => '101']])->assertSessionHasErrors('profile.pf_contribution_rate');
    }

    public function test_employee_details_and_family_are_encrypted_and_can_be_edited(): void
    {
        $company = Company::factory()->create();
        $profile = ['middle_name' => 'Middle', 'date_of_birth' => '1990-01-01', 'aadhaar_number' => '000000000001', 'pan' => 'ABCDE1234F', 'bank_ifsc' => 'ABCD0000001', 'bank_account' => '00012345', 'previous_employer_name' => 'Fictional Former Employer', 'family' => [['name' => 'Fictional Nominee', 'relation' => 'Spouse', 'pf_nominee' => '1', 'pf_share' => '100', 'gender' => 'female']]];
        $this->actingAs($company->user)->post(route('employees.store', $company), $this->employeeData($profile))->assertRedirect();
        $employee = $company->employees()->firstOrFail();
        $this->assertSame('00012345', $employee->profile['bank_account']);
        $raw = DB::table('employees')->where('id', $employee->id)->value('profile');
        $this->assertStringNotContainsString('Fictional Nominee', $raw);
        $this->assertArrayNotHasKey('profile', $employee->toArray());
        $this->get(route('employees.edit', [$company, $employee]))->assertOk()->assertSee('Fictional Nominee')->assertSee('Previous Employer')->assertSee('00012345');
        $this->put(route('employees.update', [$company, $employee]), $this->employeeData(['middle_name' => 'Updated']))->assertRedirect();
        $this->assertSame(['middle_name' => 'Updated'], $employee->fresh()->profile);
    }

    public function test_invalid_identifiers_dates_and_nominee_shares_are_rejected(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->user);
        $this->post(route('employees.store', $company), $this->employeeData(['aadhaar_number' => '123', 'pan' => 'wrong', 'date_of_birth' => '2026-10-01']))->assertSessionHasErrors(['profile.aadhaar_number', 'profile.pan', 'profile.date_of_birth']);
        $this->post(route('employees.store', $company), $this->employeeData(['pf_joined_on' => '2020-01-01', 'pf_left_on' => '2019-01-01']))->assertSessionHasErrors('profile.pf_left_on');
        $family = [['name' => 'A', 'relation' => 'Spouse', 'pf_nominee' => '1', 'pf_share' => '60'], ['name' => 'B', 'relation' => 'Child', 'pf_nominee' => '1', 'pf_share' => '60']];
        $this->post(route('employees.store', $company), $this->employeeData(['family' => $family]))->assertSessionHasErrors('profile.family');
        $family[0]['pf_nominee'] = '0';
        $family[1]['pf_share'] = '0';
        $this->post(route('employees.store', $company), $this->employeeData(['family' => $family]))->assertSessionHasErrors('profile.family.0.pf_share');
        $this->post(route('employees.store', $company), $this->employeeData(['unexpected' => 'ignored?']))->assertSessionHasErrors('profile');
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_private_photos_are_owner_scoped_and_removed_with_confirmation(): void
    {
        Storage::fake('local');
        $company = Company::factory()->create();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Zl1sAAAAASUVORK5CYII=');
        $this->actingAs($company->user)->post(route('employees.store', $company), $this->employeeData() + ['photo' => UploadedFile::fake()->createWithContent('photo.png', $png)])->assertRedirect();
        $employee = $company->employees()->firstOrFail();
        $path = $employee->photo_path;
        Storage::disk('local')->assertExists($path);
        $url = route('employees.photo', [$company, $employee, 'photo']);
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs($company->user)->put(route('employees.update', [$company, $employee]), $this->employeeData() + ['remove_photo' => '1'])->assertRedirect();
        Storage::disk('local')->assertMissing($path);
        $this->get($url)->assertNotFound();
    }

    public function test_new_pf_settings_invalidate_reviews_and_unsupported_profiles_are_blocked(): void
    {
        $input = MonthlyInput::factory()->create();
        $calculator = app(PfCalculator::class);
        $before = $calculator->fingerprint($input);
        $employee = $input->employee;
        $employee->update(['profile' => ['vpf_enabled' => '1']]);
        $this->assertNotSame($before, $calculator->fingerprint($input->fresh()));
        $this->expectException(ValidationException::class);
        MasterDetails::assertSupportedPfSettings($employee, ['coverage' => 'member']);
    }

    public function test_company_pf_setting_changes_are_blocked_for_approved_periods(): void
    {
        $company = Company::factory()->create();
        $period = PfPeriod::factory()->create(['company_id' => $company->id]);
        $approval = PfApproval::factory()->create(['pf_period_id' => $period->id]);
        $period->update(['current_approval_id' => $approval->id]);
        $this->actingAs($company->user)->put(route('companies.update', $company), ['code' => $company->code, 'name' => $company->name, 'profile' => ['pf_exempt' => '1']])->assertSessionHasErrors('profile');
        $this->assertNull($company->fresh()->profile);
        $company->update(['profile' => ['pf_covered' => '1']]);
        $this->put(route('companies.update', $company), ['code' => $company->code, 'name' => $company->name, 'profile' => null])->assertSessionHasErrors('profile');
        $this->assertSame('1', $company->fresh()->profile['pf_covered']);
    }

    public function test_extended_csv_preserves_new_fields_and_encrypts_staged_records(): void
    {
        $company = Company::factory()->create();
        $headers = 'code,name,designation,uan,joined_on,left_on,basic_wage,pf_member,middle_name,date_of_birth,bank_account';
        $csv = UploadedFile::fake()->createWithContent('extended.csv', $headers."\nNEW001,Person,,,2026-01-01,,15000,1,Middle,1990-01-01,00012345");
        $this->actingAs($company->user)->post(route('employee-import.preview', $company), ['csv' => $csv])->assertOk();
        $batch = session('employee_import');
        $this->assertIsString($batch['rows']);
        $this->assertStringNotContainsString('00012345', $batch['rows']);
        $this->assertSame('00012345', Crypt::decrypt($batch['rows'])[2]['profile']['bank_account']);
        $this->post(route('employee-import.store', $company), ['token' => $batch['token'], 'confirmed' => '1'])->assertRedirect();
        $this->assertSame('00012345', $company->employees()->firstOrFail()->profile['bank_account']);
        $this->get(route('employee-import.template', ['company' => $company, 'extended' => 1]))->assertOk();
    }
}
