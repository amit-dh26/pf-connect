<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\EcrExport;
use App\Models\Employee;
use App\Models\MonthlyInput;
use App\Models\PfApproval;
use App\Models\PfCalculation;
use App\Models\User;
use App\Support\EcrFormatter;
use App\Support\PfPeriodWorkflow;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoEcrSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class EcrExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_file_has_exact_eleven_field_layout_and_encrypted_storage(): void
    {
        [$company, $approval] = $this->approvedCompany();
        $this->actingAs($company->user)->get(route('ecr-exports.preview', [$company, $approval]))->assertOk()->assertSee('Local structural and amount checks passed')->assertDontSee('100000000001');
        $this->generate($company, $approval)->assertRedirect();
        $export = EcrExport::firstOrFail();
        $expected = "100000000001#~#Asha Sharma#~#17000#~#15000#~#15000#~#15000#~#1800#~#1250#~#550#~#0#~#0\r\n";
        $this->assertSame($expected, $export->contents);
        $this->assertCount(11, explode('#~#', rtrim($export->contents, "\r\n")));
        $this->assertSame(hash('sha256', $expected), $export->checksum);
        $this->assertStringNotContainsString('100000000001', DB::table('ecr_exports')->value('contents'));
        $this->assertArrayNotHasKey('contents', $export->toArray());
        $this->get(route('ecr-exports.show', [$company, $approval, $export]))->assertOk()->assertSee($export->checksum);
        $this->post(route('ecr-exports.download', [$company, $approval, $export]))->assertOk()->assertDownload($export->filename)->assertContent($expected);
        $this->assertDatabaseHas('ecr_export_events', ['ecr_export_id' => $export->id, 'action' => 'download_requested']);
    }

    public function test_repeated_generation_reuses_the_file_and_downloads_are_logged(): void
    {
        [$company, $approval] = $this->approvedCompany();
        $this->actingAs($company->user);
        $this->generate($company, $approval)->assertRedirect();
        $this->generate($company, $approval)->assertRedirect();
        $this->assertDatabaseCount('ecr_exports', 1);
        $this->assertDatabaseCount('ecr_export_events', 1);
        $export = EcrExport::firstOrFail();
        $this->post(route('ecr-exports.download', [$company, $approval, $export]))->assertOk();
        $this->post(route('ecr-exports.download', [$company, $approval, $export]))->assertOk();
        $this->assertDatabaseCount('ecr_export_events', 3);
    }

    public function test_missing_explicit_gross_and_refund_values_block_generation(): void
    {
        [$company, $approval] = $this->approvedCompany(['ecr_gross_wages' => null, 'ecr_refund_advances' => null]);
        $this->actingAs($company->user)->get(route('ecr-exports.preview', [$company, $approval]))->assertOk()->assertSee('gross wages are missing')->assertSee('refund of advances is missing');
        $this->generate($company, $approval)->assertSessionHasErrors('export');
        $this->assertDatabaseCount('ecr_exports', 0);
    }

    public function test_duplicate_and_missing_uans_block_generation(): void
    {
        [$company, $approval] = $this->approvedCompany([], false, 2);
        $validation = app(EcrFormatter::class)->validate($approval, 'regular', false);
        $this->assertFalse($validation['ready']);
        $this->assertStringContainsString('Duplicate UAN', implode(' ', $validation['errors']));
        [$company, $approval] = $this->approvedCompany([], false, 1, ['uan' => null]);
        $this->actingAs($company->user);
        $this->generate($company, $approval)->assertSessionHasErrors('export');
        $this->assertDatabaseCount('ecr_exports', 0);
    }

    public function test_delimiters_and_control_characters_in_names_are_rejected(): void
    {
        [$company, $approval] = $this->approvedCompany([], false, 1, ['name' => "Injected#~#Name\nSecond line"]);
        $validation = app(EcrFormatter::class)->validate($approval, 'regular', false);
        $this->assertFalse($validation['ready']);
        $this->assertNull($validation['contents']);
        $this->assertStringContainsString('control characters or field separator', implode(' ', $validation['errors']));
    }

    public function test_fractional_wages_are_flagged_instead_of_silently_rounded(): void
    {
        [$company, $approval] = $this->approvedCompany([], false, 1, [], ['epf_wages' => '15000.25', 'eps_wages' => '15000.25', 'edli_wages' => '15000.25']);
        $this->actingAs($company->user);
        $this->generate($company, $approval)->assertSessionHasErrors('export');
        $this->assertDatabaseCount('ecr_exports', 0);
    }

    public function test_inconsistent_contribution_and_gross_amounts_are_rejected(): void
    {
        [$company, $approval] = $this->approvedCompany([], false, 1, [], [], ['employee_epf' => '1700.00']);
        $validation = app(EcrFormatter::class)->validate($approval, 'regular', false);
        $this->assertFalse($validation['ready']);
        $this->assertStringContainsString('does not reconcile', implode(' ', $validation['errors']));
        [$company, $approval] = $this->approvedCompany(['ecr_gross_wages' => '15000']);
        $validation = app(EcrFormatter::class)->validate($approval, 'regular', false);
        $this->assertFalse($validation['ready']);
        $this->assertStringContainsString('below the entered', implode(' ', $validation['errors']));
    }

    public function test_demo_data_only_generates_clearly_named_test_files(): void
    {
        [$company, $approval] = $this->approvedCompany([], true, 1, ['uan' => '000000008001']);
        $this->actingAs($company->user)->get(route('ecr-exports.preview', [$company, $approval]))->assertOk()->assertSee('TEST ONLY');
        $this->generate($company, $approval)->assertSessionHasErrors('export');
        $this->generate($company, $approval, 'test')->assertRedirect();
        $export = EcrExport::firstOrFail();
        $this->assertSame('test', $export->mode);
        $this->assertStringStartsWith('TESTONLY', $export->filename);
    }

    public function test_reopening_blocks_generation_and_download_but_retains_history(): void
    {
        [$company, $approval] = $this->approvedCompany();
        $this->actingAs($company->user);
        $this->generate($company, $approval)->assertRedirect();
        $export = EcrExport::firstOrFail();
        app(PfPeriodWorkflow::class)->reopen($company, CarbonImmutable::parse('2026-10-01'), $company->user, $approval->id, 'Reopen test period to verify historical export protection.');
        $this->post(route('ecr-exports.download', [$company, $approval, $export]))->assertSessionHasErrors('export');
        $this->generate($company, $approval)->assertSessionHasErrors('export');
        $this->get(route('ecr-exports.show', [$company, $approval, $export]))->assertOk()->assertSee('Historical export');
        $this->assertDatabaseCount('ecr_exports', 1);
        $this->assertDatabaseCount('ecr_export_events', 1);
    }

    public function test_export_uses_frozen_data_even_after_current_master_or_rate_changes(): void
    {
        [$company, $approval] = $this->approvedCompany();
        $employeeId = $approval->snapshot['rows'][0]['employee_id'];
        Employee::findOrFail($employeeId)->update(['name' => 'Changed current name', 'uan' => '111111111111']);
        MonthlyInput::where('employee_id', $employeeId)->update(['ecr_gross_wages' => '99999']);
        config(['pf.version' => 'a-later-version', 'pf.employee_rate' => '10.00']);
        $this->actingAs($company->user);
        $this->generate($company, $approval)->assertRedirect();
        $body = EcrExport::firstOrFail()->contents;
        $this->assertStringContainsString('100000000001#~#Asha Sharma#~#17000', $body);
        $this->assertStringNotContainsString('Changed current name', $body);
        $this->assertStringNotContainsString('111111111111', $body);
    }

    public function test_other_users_and_nested_approvals_cannot_access_export_files(): void
    {
        [$company, $approval] = $this->approvedCompany();
        $this->actingAs($company->user);
        $this->generate($company, $approval)->assertRedirect();
        $export = EcrExport::firstOrFail();
        [$other, $otherApproval] = $this->approvedCompany();
        $this->actingAs($other->user)->get(route('ecr-exports.show', [$other, $otherApproval, $export]))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('ecr-exports.index', $company))->assertNotFound();
        $this->get(route('ecr-exports.preview', [$company, $approval]))->assertNotFound();
        $this->generate($company, $approval)->assertNotFound();
        $this->post(route('ecr-exports.download', [$company, $approval, $export]))->assertNotFound();
    }

    public function test_checksum_failure_blocks_download_without_logging_success(): void
    {
        [$company, $approval] = $this->approvedCompany();
        $this->actingAs($company->user);
        $this->generate($company, $approval)->assertRedirect();
        $export = EcrExport::firstOrFail();
        DB::table('ecr_exports')->where('id', $export->id)->update(['checksum' => str_repeat('0', 64)]);
        $this->post(route('ecr-exports.download', [$company, $approval, $export]))->assertSessionHasErrors('export');
        $this->assertDatabaseCount('ecr_export_events', 1);
    }

    public function test_generated_file_records_cannot_be_overwritten(): void
    {
        $export = EcrExport::factory()->create();
        $this->expectException(\LogicException::class);
        $export->update(['filename' => 'overwritten.txt']);
    }

    public function test_demo_fixture_supports_export_without_automatic_approval_or_filing(): void
    {
        $this->seed(DemoEcrSeeder::class);
        $user = User::where('email', 'demo@pfconnect.test')->firstOrFail();
        $company = $user->companies()->where('code', 'DEMO-ECR')->firstOrFail();
        $this->assertTrue($company->is_demo);
        $this->assertSame(3, $company->employees()->count());
        $this->assertDatabaseCount('pf_approvals', 0);
        $this->actingAs($user)->get(route('ecr-exports.index', $company))->assertOk()->assertSee('Approve a PF review month first');
        $workflow = app(PfPeriodWorkflow::class);
        $month = CarbonImmutable::parse('2026-10-01');
        $preview = $workflow->preview($company, $month);
        $approval = $workflow->approve($company, $month, $user, $preview['fingerprint'], 'Fictional demo approval for automated format testing.');
        $this->generate($company, $approval, 'test')->assertRedirect();
        $export = EcrExport::firstOrFail();
        $this->assertSame(3, $export->member_count);
        $this->assertSame('6000.00', $export->totals['employee_epf']);
        $this->seed(DemoEcrSeeder::class);
        $this->assertDatabaseCount('ecr_exports', 1);
        $this->assertSame(3, $company->employees()->count());
    }

    public function test_excluded_employees_are_omitted_but_nil_returns_are_not_generated(): void
    {
        [$company, $approval] = $this->approvedCompany(count: 2, excludeLast: true);
        $validation = app(EcrFormatter::class)->validate($approval, 'regular', false);
        $this->assertTrue($validation['ready']);
        $this->assertCount(1, $validation['rows']);
        $this->assertSame(1, $validation['excluded']);
        $this->assertSame('1800.00', $validation['totals']['employee_epf']);
        [$company, $approval] = $this->approvedCompany(excludeLast: true);
        $validation = app(EcrFormatter::class)->validate($approval, 'regular', false);
        $this->assertFalse($validation['ready']);
        $this->assertStringContainsString('Nil returns', implode(' ', $validation['errors']));
    }

    public function test_monthly_export_fields_are_validated_persisted_and_locked_after_approval(): void
    {
        [$company, $approval] = $this->approvedCompany();
        $employee = $company->employees()->firstOrFail();
        $data = ['month' => '2026-10', 'paid_days' => 31, 'ncp_days' => 0, 'earned_basic' => '15000.00', 'earned_da' => '0.00', 'earned_other' => '2000.00', 'ecr_gross_wages' => '17000', 'ecr_refund_advances' => '0'];
        $this->actingAs($company->user)->put(route('monthly-inputs.update', [$company, $employee]), $data)->assertSessionHasErrors('month');
        app(PfPeriodWorkflow::class)->reopen($company, CarbonImmutable::parse('2026-10-01'), $company->user, $approval->id, 'Reopen to test validation of the export metadata.');
        $this->put(route('monthly-inputs.update', [$company, $employee]), array_replace($data, ['ecr_gross_wages' => '17000.5', 'ecr_refund_advances' => '-1']))->assertSessionHasErrors(['ecr_gross_wages', 'ecr_refund_advances']);
        $this->put(route('monthly-inputs.update', [$company, $employee]), array_replace($data, ['ecr_gross_wages' => '16000']))->assertSessionHasErrors('ecr_gross_wages');
        $this->put(route('monthly-inputs.update', [$company, $employee]), $data)->assertRedirect();
        $input = $employee->monthlyInputs()->firstOrFail();
        $this->assertSame('17000.00', $input->ecr_gross_wages);
        $this->assertSame('0.00', $input->ecr_refund_advances);
        $this->get(route('monthly-inputs.edit', ['company' => $company, 'employee' => $employee, 'month' => '2026-10']))->assertOk()->assertSee('ECR export inputs');
    }

    public function test_demo_seeders_do_not_repopulate_or_change_an_already_locked_company(): void
    {
        [$company, $approval] = $this->approvedCompany();
        $company->user->update(['email' => 'demo@pfconnect.test', 'name' => 'Demo User']);
        $company->update(['code' => 'DEMO-ACS']);
        $this->seed(DemoEcrSeeder::class);
        $this->assertSame(1, $company->employees()->count());
        $this->assertSame(1, MonthlyInput::whereHas('employee', fn ($query) => $query->where('company_id', $company->id))->count());
        $this->assertSame($approval->id, $company->pfPeriods()->firstOrFail()->current_approval_id);
        $this->assertDatabaseCount('pf_approvals', 1);
    }

    private function generate(Company $company, PfApproval $approval, string $mode = 'regular'): TestResponse
    {
        return $this->post(route('ecr-exports.generate', [$company, $approval]), ['mode' => $mode, 'confirmed' => '1']);
    }

    private function approvedCompany(array $inputOverrides = [], bool $demo = false, int $count = 1, array $employeeOverrides = [], array $reviewOverrides = [], array $resultOverrides = [], bool $excludeLast = false): array
    {
        $company = Company::factory()->create(['pf_code' => 'MH/BAN/1234567/000']);
        $company->forceFill(['is_demo' => $demo])->save();
        for ($i = 1; $i <= $count; $i++) {
            $employee = Employee::factory()->create(array_replace(['company_id' => $company->id, 'code' => 'EMP00'.$i, 'name' => 'Asha Sharma', 'uan' => '100000000001'], $employeeOverrides));
            $input = MonthlyInput::factory()->create(array_replace(['employee_id' => $employee->id, 'updated_by' => $company->user_id, 'paid_days' => '31', 'ncp_days' => 0, 'earned_basic' => '15000.00', 'earned_da' => '0.00', 'earned_other' => '2000.00', 'ecr_gross_wages' => '17000', 'ecr_refund_advances' => '0'], $inputOverrides));
            $review = array_replace(['coverage' => 'member', 'eps_eligible' => 'yes', 'epf_wages' => '15000.00', 'eps_wages' => '15000.00', 'edli_wages' => '15000.00', 'review_note' => 'Fictional standard review for export testing.'], $reviewOverrides);
            $result = array_replace(['employee_epf' => '1800.00', 'employer_total' => '1800.00', 'employer_eps' => '1250.00', 'employer_epf' => '550.00', 'edli_estimate' => '75.00'], $resultOverrides);
            if ($excludeLast && $i === $count) {
                $review = array_replace($review, ['coverage' => 'excluded', 'eps_eligible' => 'no', 'epf_wages' => '0.00', 'eps_wages' => '0.00', 'edli_wages' => '0.00']);
                $result = array_fill_keys(array_keys($result), '0.00');
            }
            PfCalculation::factory()->create(['monthly_input_id' => $input->id, 'review' => $review, 'result' => $result]);
        }
        $workflow = app(PfPeriodWorkflow::class);
        $month = CarbonImmutable::parse('2026-10-01');
        $preview = $workflow->preview($company, $month);
        $approval = $workflow->approve($company, $month, $company->user, $preview['fingerprint'], 'Reviewed this fictional period for export testing.');

        return [$company, $approval];
    }
}
