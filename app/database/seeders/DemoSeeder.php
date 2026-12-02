<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo data may only be installed in local or testing environments.');
        }

        DB::transaction(function (): void {
            $user = User::firstOrCreate(['email' => 'demo@pfconnect.test'], [
                'name' => 'Demo User',
                'password' => 'PFConnect-Demo-2026!',
            ]);

            if ($user->name !== 'Demo User') {
                throw new RuntimeException('The demo email belongs to another account. No sample records were added.');
            }

            $companies = [
                ['code' => 'DEMO-ACS', 'name' => 'Demo Air Cool Services', 'city' => 'Mumbai', 'count' => 24],
                ['code' => 'DEMO-SMF', 'name' => 'Demo Sunrise Manufacturing', 'city' => 'Pune', 'count' => 16],
                ['code' => 'DEMO-HSS', 'name' => 'Demo Harbour Support Services', 'city' => 'Thane', 'count' => 8],
            ];
            $names = ['Asha Sharma', 'Ravi Kumar', 'Neha Patil', 'Imran Shaikh', 'Priya Nair', 'Vikram Singh', 'Sneha Joshi', 'Arjun Mehta', 'Pooja Desai', 'Amit Verma', 'Farah Khan', 'Sanjay More', 'Kavita Rao', 'Rahul Shah', 'Meera Iyer', 'Nitin Pawar', 'Anjali Kulkarni', 'Deepak Yadav', 'Sana Ansari', 'Manoj Gupta', 'Ritu Jain', 'Suresh Bhosale', 'Divya Menon', 'Kiran Chavan'];
            $designations = ['Technician', 'Supervisor', 'Accounts Executive', 'Office Assistant', 'Operations Executive', 'Manager'];
            $wages = ['9500.00', '12000.00', '15000.00', '15000.50', '18000.00', '22000.00', '25000.00', '30000.00'];

            foreach ($companies as $companyIndex => $sample) {
                $company = $user->companies()->firstOrCreate(['code' => $sample['code']], [
                    'name' => $sample['name'],
                    'city' => $sample['city'],
                    'address' => 'Fictional demonstration address — '.$sample['city'].'. Not for statutory filing.',
                    'pf_code' => null,
                ]);

                $company = $company->newQuery()->whereKey($company->id)->lockForUpdate()->firstOrFail();
                if (! $company->is_demo) {
                    $company->forceFill(['is_demo' => true])->save();
                }

                if ($company->pfPeriods()->whereNotNull('current_approval_id')->exists()) {
                    continue;
                }

                for ($number = 1; $number <= $sample['count']; $number++) {
                    $pfMember = $number % 6 !== 0;
                    $company->employees()->firstOrCreate(['code' => sprintf('EMP%03d', $number)], [
                        'name' => $names[($number - 1 + $companyIndex * 5) % count($names)],
                        'designation' => $designations[($number - 1) % count($designations)],
                        'uan' => $pfMember && $number % 5 !== 0 ? sprintf('000000%06d', ($companyIndex + 1) * 1000 + $number) : null,
                        'joined_on' => sprintf('2025-%02d-%02d', (($number - 1) % 12) + 1, (($number - 1) % 25) + 1),
                        'left_on' => $number % 8 === 0 ? '2026-10-15' : null,
                        'basic_wage' => $wages[($number - 1) % count($wages)],
                        'pf_member' => $pfMember,
                    ]);
                }
            }
        });
    }
}
