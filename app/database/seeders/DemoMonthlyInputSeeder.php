<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoMonthlyInputSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo monthly inputs are only available in local or testing environments.');
        }

        $this->call(DemoSeeder::class);
        $user = User::where('email', 'demo@pfconnect.test')->firstOrFail();

        DB::transaction(function () use ($user): void {
            foreach ($user->companies()->whereIn('code', ['DEMO-ACS', 'DEMO-SMF', 'DEMO-HSS'])->with('employees')->get() as $company) {
                $company = $company->newQuery()->whereKey($company->id)->lockForUpdate()->firstOrFail();
                if ($company->pfPeriods()->whereNotNull('current_approval_id')->exists()) {
                    continue;
                }
                foreach (['2026-10-01', '2026-11-01'] as $monthValue) {
                    $month = CarbonImmutable::parse($monthValue);
                    foreach ($company->employees as $index => $employee) {
                        $from = $month->max($employee->joined_on);
                        $to = $month->endOfMonth()->startOfDay();
                        if ($employee->left_on) {
                            $to = $to->min($employee->left_on);
                        }
                        if ($from->gt($to)) {
                            continue;
                        }
                        $available = (int) $from->diffInDays($to) + 1;
                        $ncpDays = min($index % 4, $available);
                        $paidDays = $available - $ncpDays;
                        $employee->monthlyInputs()->firstOrCreate(['month' => $monthValue], [
                            'paid_days' => $paidDays,
                            'ncp_days' => $ncpDays,
                            'earned_basic' => bcdiv(bcmul($employee->basic_wage, (string) $paidDays, 4), (string) $month->daysInMonth, 2),
                            'earned_da' => '500.00',
                            'earned_other' => '2000.00',
                            'remarks' => 'Fictional demo inputs. Not a verified payroll calculation or statutory return.',
                            'updated_by' => $user->id,
                        ]);
                    }
                }
            }
        });
    }
}
