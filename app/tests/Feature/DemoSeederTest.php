<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_account_can_sign_in_and_browse_the_sample_companies_and_employees(): void
    {
        $this->seed(DemoSeeder::class);
        $this->assertDatabaseCount('companies', 3);
        $this->assertDatabaseCount('employees', 48);
        $demo = User::where('email', 'demo@pfconnect.test')->firstOrFail();
        $this->assertTrue(Hash::check('PFConnect-Demo-2026!', $demo->password));
        $this->post('/login', ['email' => $demo->email, 'password' => 'PFConnect-Demo-2026!'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Demo Air Cool Services')->assertSee('Demo Sunrise Manufacturing');
        $company = $demo->companies()->where('code', 'DEMO-ACS')->firstOrFail();
        $this->get(route('employees.index', $company))->assertOk()->assertSee('Asha Sharma');
        $this->assertSame(3, $company->employees()->whereNotNull('left_on')->count());
        $this->assertSame(4, $company->employees()->where('pf_member', false)->count());
        $this->assertTrue($company->employees()->whereNull('uan')->exists());
    }

    public function test_rerunning_demo_seeding_preserves_existing_records_and_manual_edits(): void
    {
        $existing = User::factory()->create();
        $company = $existing->companies()->create(['code' => 'OWN', 'name' => 'Existing Company']);
        $this->seed(DemoSeeder::class);
        $demo = User::where('email', 'demo@pfconnect.test')->firstOrFail();
        $employee = $demo->companies()->firstOrFail()->employees()->firstOrFail();
        $employee->update(['name' => 'Edited sample employee']);
        $demo->update(['password' => 'a-changed-demo-password']);
        $this->seed(DemoSeeder::class);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('companies', 4);
        $this->assertDatabaseCount('employees', 48);
        $this->assertSame('Edited sample employee', $employee->fresh()->name);
        $this->assertTrue(Hash::check('a-changed-demo-password', $demo->fresh()->password));
        $this->actingAs($existing)->get('/')->assertSee('Existing Company')->assertDontSee('Demo Air Cool Services');
        $this->assertSame($existing->id, $company->fresh()->user_id);
    }

    public function test_an_existing_non_demo_account_is_not_repurposed(): void
    {
        User::factory()->create(['email' => 'demo@pfconnect.test', 'name' => 'Existing Person']);
        try {
            $this->seed(DemoSeeder::class);
            $this->fail('Expected the existing account to be protected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('belongs to another account', $exception->getMessage());
        }
        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('employees', 0);
    }
}
