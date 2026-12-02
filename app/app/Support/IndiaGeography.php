<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Employee;
use App\Models\MasterRecord;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class IndiaGeography
{
    private static ?array $catalog = null;

    public function catalog(): array
    {
        return self::$catalog ??= json_decode(file_get_contents(resource_path('data/india-geography.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public function states(): array
    {
        return collect($this->catalog()['states'])->keyBy('code')->all();
    }

    public function install(Company $company, bool $refresh = false): void
    {
        $version = $this->catalog()['version'];
        if (! $refresh && $company->geography_version === $version) {
            return;
        }
        app(PfPeriodWorkflow::class)->withCompanyLock($company, function (Company $locked) use ($version, $refresh, $company): void {
            if (! $refresh && $locked->geography_version === $version) {
                return;
            }
            $records = $locked->masterRecords()->whereIn('type', ['state', 'location'])->get();
            $catalogKeys = $records->whereNotNull('catalog_key')->keyBy('catalog_key');
            $codes = $records->mapWithKeys(fn ($record) => [$record->type.':'.strtolower($record->code) => true])->all();
            $names = $records->keyBy(fn ($record) => $record->type.':'.($record->state_id ?? '').':'.mb_strtolower(trim($record->name)));
            $newCities = [];
            $now = now();
            foreach ($this->states() as $code => $state) {
                $key = 'state:'.$code;
                $record = $catalogKeys->get($key) ?? $records->first(fn ($item) => $item->id === $locked->state_id && $item->type === 'state' && mb_strtolower(trim($item->name)) === mb_strtolower($state['name'])) ?? $names->get('state::'.mb_strtolower($state['name']));
                if (! $record) {
                    $record = new MasterRecord(['code' => $this->availableCode('state', 'IN-'.$code, $codes), 'name' => $state['name'], 'active' => true]);
                    $record->company_id = $locked->id;
                    $record->type = 'state';
                }
                if (! $record->catalog_key) {
                    $record->catalog_key = $key;
                    $record->save();
                }
                foreach ($state['cities'] as $city) {
                    $cityKey = 'city:'.$code.':'.substr(hash('sha256', mb_strtolower($city)), 0, 20);
                    $existing = $catalogKeys->get($cityKey) ?? $names->get('location:'.$record->id.':'.mb_strtolower($city));
                    if ($existing) {
                        if (! $existing->catalog_key) {
                            $existing->catalog_key = $cityKey;
                            $existing->save();
                        }

                        continue;
                    }
                    $newCities[] = ['company_id' => $locked->id, 'type' => 'location', 'code' => $this->availableCode('location', $code.'-'.strtoupper(substr(hash('sha256', $city), 0, 10)), $codes), 'name' => $city, 'state_id' => $record->id, 'catalog_key' => $cityKey, 'active' => true, 'created_at' => $now, 'updated_at' => $now];
                }
            }
            foreach (array_chunk($newCities, 200) as $chunk) {
                MasterRecord::insert($chunk);
            }
            $locked->forceFill(['geography_version' => $version])->save();
            $company->setAttribute('geography_version', $version);
        });
    }

    private function availableCode(string $type, string $base, array &$codes): string
    {
        $candidate = $base;
        $suffix = 1;
        while (isset($codes[$type.':'.strtolower($candidate)])) {
            $candidate = $base.'-'.$suffix++;
        }
        $codes[$type.':'.strtolower($candidate)] = true;

        return $candidate;
    }

    public static function locationRule(Company $company, ?Employee $employee = null): Exists
    {
        return Rule::exists('master_records', 'id')->where('company_id', $company->id)->where('type', 'location')
            ->where(fn ($query) => $query->where('active', true)->when($employee?->location_id, fn ($query) => $query->orWhere('id', $employee->location_id)))
            ->where(function ($query) use ($company, $employee): void {
                if ($company->state_id) {
                    $query->where('state_id', $company->state_id);
                } else {
                    $query->whereRaw('1 = 0');
                }
                if ($employee?->location_id) {
                    $query->orWhere('id', $employee->location_id);
                }
            });
    }
}
