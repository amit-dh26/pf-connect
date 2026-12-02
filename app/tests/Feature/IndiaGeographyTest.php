<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\MasterRecord;
use App\Models\User;
use App\Support\IndiaGeography;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class IndiaGeographyTest extends TestCase
{
    use RefreshDatabase;

    private function selectLabels(string $html, string $id): string
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $node = $xpath->query('//select[@id="'.$id.'"]')->item(0);
        $this->assertNotNull($node);

        return $node->textContent;
    }

    private function employeeData(array $extra = []): array
    {
        return array_replace(['code' => 'GEO001', 'name' => 'Geography Demo', 'joined_on' => '2026-01-01', 'basic_wage' => '15000', 'pf_member' => '1'], $extra);
    }

    private function companyWithGeography(): Company
    {
        $company = Company::factory()->create();
        app(IndiaGeography::class)->install($company);
        $company->update(['state_id' => $company->masterRecords()->where('catalog_key', 'state:MH')->value('id')]);

        return $company;
    }

    public function test_offline_catalog_covers_every_state_and_ut_with_starter_cities(): void
    {
        $states = app(IndiaGeography::class)->states();
        $this->assertCount(36, $states);
        $this->assertCount(28, array_filter($states, fn ($state) => $state['type'] === 'State'));
        $this->assertCount(8, array_filter($states, fn ($state) => $state['type'] === 'Union Territory'));
        $this->assertGreaterThan(1200, array_sum(array_map(fn ($state) => count($state['cities']), $states)));
        foreach ($states as $state) {
            $this->assertNotEmpty($state['cities']);
        }
        $this->assertContains('Mumbai', $states['MH']['cities']);
        $this->assertContains('Gangtok', $states['SK']['cities']);
        $this->assertContains('Kavaratti', $states['LD']['cities']);
        $this->assertContains('Leh', $states['LA']['cities']);
    }

    public function test_new_company_can_choose_state_and_city_before_first_save(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('companies.create'))->assertOk();
        $this->assertStringContainsString('Maharashtra', $this->selectLabels($response->getContent(), 'state_code'));
        $this->post(route('companies.store'), ['code' => 'GEO', 'name' => 'Demo Geography Company', 'state_code' => 'MH', 'city' => 'Mumbai'])->assertRedirect();
        $company = $user->companies()->firstOrFail();
        $this->assertSame('state:MH', $company->state->catalog_key);
        $this->assertSame('Mumbai', $company->city);
        $this->assertSame(36, $company->masterRecords()->where('type', 'state')->count());
        $edit = $this->get(route('companies.edit', $company))->assertOk();
        $this->assertStringContainsString('Pune', $this->selectLabels($edit->getContent(), 'master-city'));
        $this->post(route('companies.store'), ['code' => 'BAD', 'name' => 'Wrong City', 'state_code' => 'MH', 'city' => 'Bengaluru'])->assertSessionHasErrors('city');
        $this->assertDatabaseCount('companies', 1);
    }

    public function test_employee_options_and_save_rules_follow_company_state(): void
    {
        $company = $this->companyWithGeography();
        $mumbai = $company->masterRecords()->where('name', 'Mumbai')->where('type', 'location')->firstOrFail();
        $bengaluru = $company->masterRecords()->where('name', 'Bengaluru')->where('type', 'location')->firstOrFail();
        $response = $this->actingAs($company->user)->get(route('employees.create', $company))->assertOk();
        $options = $this->selectLabels($response->getContent(), 'location_id');
        $this->assertStringContainsString('Mumbai', $options);
        $this->assertStringNotContainsString('Bengaluru', $options);
        $this->post(route('employees.store', $company), $this->employeeData(['location_id' => $bengaluru->id]))->assertSessionHasErrors('location_id');
        $this->post(route('employees.store', $company), $this->employeeData(['location_id' => $mumbai->id]))->assertRedirect();
        $this->assertDatabaseHas('employees', ['company_id' => $company->id, 'location_id' => $mumbai->id]);
    }

    public function test_existing_out_of_state_location_is_visible_and_can_be_retained(): void
    {
        $company = $this->companyWithGeography();
        $bengaluru = $company->masterRecords()->where('name', 'Bengaluru')->where('type', 'location')->firstOrFail();
        $another = $company->masterRecords()->where('name', 'Mysore')->where('type', 'location')->firstOrFail();
        $employee = Employee::factory()->create(['company_id' => $company->id, 'location_id' => $bengaluru->id]);
        $this->actingAs($company->user)->get(route('employees.edit', [$company, $employee]))->assertOk()->assertSee('existing location outside company state');
        $this->put(route('employees.update', [$company, $employee]), $this->employeeData(['location_id' => $bengaluru->id]))->assertRedirect();
        $this->put(route('employees.update', [$company, $employee]), $this->employeeData(['location_id' => $another->id]))->assertSessionHasErrors('location_id');
        $this->assertSame($bengaluru->id, $employee->fresh()->location_id);
    }

    public function test_install_is_idempotent_and_preserves_custom_codes_inactive_cities_and_selection(): void
    {
        $company = Company::factory()->create();
        $state = MasterRecord::factory()->create(['company_id' => $company->id, 'code' => 'LEGACY-MH', 'name' => 'Maharashtra']);
        $city = MasterRecord::factory()->create(['company_id' => $company->id, 'type' => 'location', 'code' => 'OLD-MUM', 'name' => 'Mumbai', 'state_id' => $state->id, 'active' => false]);
        $custom = MasterRecord::factory()->create(['company_id' => $company->id, 'type' => 'location', 'name' => 'Custom Factory Site', 'state_id' => $state->id]);
        $company->update(['state_id' => $state->id]);
        $service = app(IndiaGeography::class);
        $service->install($company);
        $count = $company->masterRecords()->count();
        $service->install($company, true);
        $this->assertSame($count, $company->masterRecords()->count());
        $this->assertSame($state->id, $company->fresh()->state_id);
        $this->assertSame('LEGACY-MH', $state->fresh()->code);
        $this->assertSame('OLD-MUM', $city->fresh()->code);
        $this->assertFalse($city->fresh()->active);
        $this->assertSame('Custom Factory Site', $custom->fresh()->name);
        $this->assertSame(36, $company->masterRecords()->where('type', 'state')->count());
    }

    public function test_company_without_state_cannot_assign_new_locations_and_cross_company_ids_are_rejected(): void
    {
        $company = $this->companyWithGeography();
        $location = $company->masterRecords()->where('type', 'location')->firstOrFail();
        $company->update(['state_id' => null]);
        $this->actingAs($company->user)->post(route('employees.store', $company), $this->employeeData(['location_id' => $location->id]))->assertSessionHasErrors('location_id');
        $this->get(route('employees.create', $company))->assertOk()->assertSee('Select the company state first');
        $other = Company::factory()->create(['user_id' => $company->user_id]);
        $this->post(route('employees.store', $other), $this->employeeData(['location_id' => $location->id]))->assertSessionHasErrors('location_id');
    }

    public function test_csv_confirmation_rechecks_a_changed_company_state(): void
    {
        $company = $this->companyWithGeography();
        $mumbai = $company->masterRecords()->where('type', 'location')->where('name', 'Mumbai')->firstOrFail();
        $csv = 'code,name,designation,uan,joined_on,left_on,basic_wage,pf_member,location_id'."\nGEO001,Sample,,,2026-01-01,,15000,1,".$mumbai->id;
        $this->actingAs($company->user)->post(route('employee-import.preview', $company), ['csv' => UploadedFile::fake()->createWithContent('staff.csv', $csv)])->assertOk();
        $token = session('employee_import.token');
        $company->update(['state_id' => $company->masterRecords()->where('catalog_key', 'state:KA')->value('id')]);
        $this->post(route('employee-import.store', $company), ['token' => $token, 'confirmed' => 1])->assertSessionHasErrors('record_2');
        $this->assertDatabaseCount('employees', 0);
    }
}
