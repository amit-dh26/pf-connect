<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_run_creates_one_local_account_and_closes_setup(): void
    {
        $this->get('/login')->assertRedirect('/setup');
        $this->get('/setup')->assertOk()->assertSee('Make this workspace yours.');
        $this->post('/setup', ['name' => 'Local Admin', 'email' => 'admin@example.test', 'password' => 'a-long-local-password', 'password_confirmation' => 'a-long-local-password'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertTrue(Hash::check('a-long-local-password', User::first()->password));
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/setup')->assertRedirect('/login');
        $this->post('/setup', ['name' => 'Other'])->assertForbidden();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_setup_requires_a_confirmed_strong_password(): void
    {
        $this->post('/setup', ['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'short', 'password_confirmation' => 'different'])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_rejects_bad_credentials_and_accepts_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => 'a-long-local-password']);
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'a-long-local-password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_workspace_requires_authentication(): void
    {
        $company = Company::factory()->create();
        $this->get('/')->assertRedirect('/login');
        $this->get(route('employees.index', $company))->assertRedirect('/login');
        $this->post(route('companies.store'), ['name' => 'Unauthorized'])->assertRedirect('/login');
    }

    public function test_company_creation_updates_and_duplicate_codes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('companies.store'), ['name' => 'Sample Company', 'code' => 'CO001'])->assertRedirect();
        $company = $user->companies()->firstOrFail();
        $this->assertDatabaseHas('companies', ['user_id' => $user->id, 'code' => 'CO001']);
        $this->post(route('companies.store'), ['name' => 'Duplicate', 'code' => 'CO001'])->assertSessionHasErrors('code');
        $this->put(route('companies.update', $company), ['name' => 'Updated Company', 'code' => 'CO001', 'city' => 'Mumbai'])->assertRedirect();
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'name' => 'Updated Company', 'city' => 'Mumbai']);
    }

    public function test_company_access_is_scoped_to_the_current_user(): void
    {
        $owner = User::factory()->create();
        $foreign = Company::factory()->create(['name' => 'Private Company']);
        $this->actingAs($owner)->get('/')->assertOk()->assertDontSee('Private Company');
        $this->get(route('employees.index', $foreign))->assertNotFound();
        $this->get(route('companies.edit', $foreign))->assertNotFound();
        $this->put(route('companies.update', $foreign), ['name' => 'Tampered', 'code' => 'OTHER'])->assertNotFound();
        $this->assertDatabaseHas('companies', ['id' => $foreign->id, 'name' => 'Private Company']);
    }

    public function test_employee_entry_preserves_identifiers_and_decimal_wages(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->user)->post(route('employees.store', $company), $this->employeeData())->assertRedirect(route('employees.index', $company));
        $employee = $company->employees()->firstOrFail();
        $this->assertSame('000000000001', $employee->uan);
        $this->assertSame('15000.25', $employee->basic_wage);
        $this->assertSame('0001', $employee->code);
        $this->get(route('employees.index', $company))->assertOk()->assertSee('Asha Sharma')->assertSee('15,000.25');
        $this->get(route('employees.edit', [$company, $employee]))->assertOk()->assertSee('000000000001');
    }

    public function test_employee_codes_are_unique_within_a_company(): void
    {
        $company = Company::factory()->create();
        $other = Company::factory()->create(['user_id' => $company->user_id]);
        $this->actingAs($company->user)->post(route('employees.store', $company), $this->employeeData())->assertRedirect();
        $this->post(route('employees.store', $company), $this->employeeData())->assertSessionHasErrors('code');
        $this->post(route('employees.store', $other), $this->employeeData())->assertRedirect();
        $this->assertDatabaseCount('employees', 2);
    }

    public function test_employee_validation_rejects_invalid_dates_uan_and_wages(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->user)->post(route('employees.store', $company), array_replace($this->employeeData(), ['uan' => '123', 'basic_wage' => '-1', 'left_on' => '2025-01-01']))->assertSessionHasErrors(['uan', 'basic_wage', 'left_on']);
        $this->post(route('employees.store', $company), array_replace($this->employeeData(), ['joined_on' => '2099-01-01', 'basic_wage' => '1.234']))->assertSessionHasErrors(['joined_on', 'basic_wage']);
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_employee_cannot_be_read_or_updated_through_a_different_company(): void
    {
        $company = Company::factory()->create();
        $other = Company::factory()->create(['user_id' => $company->user_id]);
        $employee = Employee::factory()->create(['company_id' => $other->id]);
        $this->actingAs($company->user)->get(route('employees.edit', [$company, $employee]))->assertNotFound();
        $this->put(route('employees.update', [$company, $employee]), $this->employeeData())->assertNotFound();
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'company_id' => $other->id, 'name' => $employee->name]);
    }

    public function test_employee_update_and_filters_use_persisted_records(): void
    {
        $company = Company::factory()->create();
        $employee = Employee::factory()->create(['company_id' => $company->id, 'name' => 'Asha Sharma']);
        Employee::factory()->create(['company_id' => $company->id, 'name' => 'Ravi Kumar']);
        $this->actingAs($company->user)->put(route('employees.update', [$company, $employee]), array_replace($this->employeeData(), ['left_on' => '2026-10-31']))->assertRedirect();
        $this->get(route('employees.index', $company).'?q=Asha')->assertOk()->assertSee('Asha Sharma')->assertDontSee('Ravi Kumar');
        $this->get(route('employees.index', $company).'?status=active')->assertOk()->assertSee('Ravi Kumar')->assertDontSee('Asha Sharma');
        $this->get(route('employees.index', $company).'?status=left')->assertOk()->assertSee('Asha Sharma')->assertDontSee('Ravi Kumar');
    }

    public function test_stored_html_is_escaped_in_company_and_employee_views(): void
    {
        $company = Company::factory()->create(['name' => '<script>alert(1)</script>']);
        Employee::factory()->create(['company_id' => $company->id, 'name' => '<script>alert(2)</script>']);
        $this->actingAs($company->user)->get('/')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $this->get(route('employees.index', $company))->assertOk()->assertDontSee('<script>alert(2)</script>', false);
    }

    private function employeeData(): array
    {
        return ['code' => '0001', 'name' => 'Asha Sharma', 'joined_on' => '2026-01-01', 'basic_wage' => '15000.25', 'pf_member' => '1', 'uan' => '000000000001'];
    }
}
