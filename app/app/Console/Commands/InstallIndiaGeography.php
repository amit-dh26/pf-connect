<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Support\IndiaGeography;
use Illuminate\Console\Command;

class InstallIndiaGeography extends Command
{
    protected $signature = 'geography:install {--refresh : Add missing reference records without overwriting existing records}';

    protected $description = 'Install bundled Indian state/UT and city records for existing companies';

    public function handle(IndiaGeography $geography): int
    {
        $count = 0;
        foreach (Company::lazyById(100) as $company) {
            $geography->install($company, (bool) $this->option('refresh'));
            $count++;
        }
        $this->info('Indian geography is available for '.$count.' companies. Existing records and state selections were preserved.');

        return self::SUCCESS;
    }
}
