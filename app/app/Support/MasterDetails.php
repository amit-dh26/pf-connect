<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Employee;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class MasterDetails
{
    public static function fields(string $kind): array
    {
        return collect(config('masters.'.$kind))->pluck('fields')->flatten(1)->reject(fn (array $field) => $field['core'] ?? false)->keyBy('key')->all();
    }

    public static function rules(string $kind, ?Company $company = null, ?Employee $employee = null): array
    {
        $fields = self::fields($kind);
        $keys = array_keys($fields);
        if ($kind === 'employee') {
            $keys[] = 'family';
        }
        $rules = ['profile' => ['sometimes', 'nullable', 'array:'.implode(',', $keys)]];
        foreach ($fields as $key => $field) {
            if (isset($field['master_type'])) {
                $exists = Rule::exists('master_records', 'id')->where('company_id', $company?->id ?? 0)->where('type', $field['master_type']);
                $current = data_get($employee?->profile, $key);
                $exists->where(fn ($query) => $query->where('active', true)->when($current, fn ($query) => $query->orWhere('id', $current)));
                $rules['profile.'.$key] = ['nullable', 'integer', $exists];

                continue;
            }
            $typeRules = match ($field['type']) {
                'select' => [Rule::in(array_keys($field['options']))],
                'number' => ['numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
                'integer' => ['integer', 'min:0', 'max:999999'],
                'date' => ['date_format:Y-m-d'],
                'time' => ['date_format:H:i'],
                'email' => ['email', 'max:150'],
                'url' => ['url:http,https', 'max:150'],
                default => ['string', 'max:'.$field['max']],
            };
            $rules['profile.'.$key] = ['nullable', ...$typeRules];
        }
        foreach (['pf_contribution_rate', 'inspection_charge_rate'] as $rate) {
            if (isset($rules['profile.'.$rate])) {
                $rules['profile.'.$rate] = ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'];
            }
        }
        if ($kind === 'employee') {
            $rules += [
                'profile.family' => ['nullable', 'array', 'max:20'],
                'profile.family.*' => ['array:name,gender,relation,date_of_birth,is_family,pf_nominee,pension_nominee,pf_share'],
                'profile.family.*.name' => ['required', 'string', 'max:150'],
                'profile.family.*.gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
                'profile.family.*.relation' => ['required', 'string', 'max:60'],
                'profile.family.*.date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
                'profile.family.*.is_family' => ['nullable', 'boolean'],
                'profile.family.*.pf_nominee' => ['nullable', 'boolean'],
                'profile.family.*.pension_nominee' => ['nullable', 'boolean'],
                'profile.family.*.pf_share' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            ];
            $rules['profile.aadhaar_number'] = ['nullable', 'regex:/^[0-9]{12}$/'];
            $rules['profile.pan'] = ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'];
            $rules['profile.bank_ifsc'] = ['nullable', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'];
            $rules['profile.date_of_birth'] = ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'before_or_equal:joined_on'];
            $rules['profile.date_of_death'][] = 'before_or_equal:today';
        }

        return $rules;
    }

    public static function checkDatesAndNominees(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }
        $profile = $validator->getData()['profile'] ?? [];
        foreach (['pf', 'pension', 'previous_pf', 'previous_pension'] as $prefix) {
            $start = $profile[$prefix.'_joined_on'] ?? null;
            $end = $profile[$prefix.'_left_on'] ?? null;
            if ($start && $end && $end < $start) {
                $validator->errors()->add('profile.'.$prefix.'_left_on', 'Leaving date cannot precede the corresponding joining date.');
            }
        }
        $share = '0.00';
        foreach ($profile['family'] ?? [] as $index => $member) {
            $value = (string) ($member['pf_share'] ?? '0');
            $share = bcadd($share, $value, 2);
            if (bccomp($value, '0', 2) > 0 && ! ($member['pf_nominee'] ?? false)) {
                $validator->errors()->add("profile.family.{$index}.pf_share", 'A PF share requires PF nominee to be Yes.');
            }
        }
        if (bccomp($share, '100', 2) > 0) {
            $validator->errors()->add('profile.family', 'Total PF nominee shares cannot exceed 100%.');
        }
    }

    public static function assertSupportedPfSettings(Employee $employee, array $review): void
    {
        $company = $employee->company->profile ?? [];
        $profile = $employee->profile ?? [];
        $unsupported = (string) ($company['pf_covered'] ?? '') === '0'
            || (bool) ($company['pf_exempt'] ?? false)
            || (bool) ($company['edli_exempt'] ?? false)
            || (isset($company['pf_contribution_rate']) && bccomp((string) $company['pf_contribution_rate'], config('pf.employee_rate'), 2) !== 0)
            || ($profile['pf_exemption_status'] ?? null) === 'exempted'
            || (bool) ($profile['vpf_enabled'] ?? false)
            || (bool) ($profile['defer_pension'] ?? false)
            || (isset($profile['wages_type']) && $profile['wages_type'] !== 'monthly');
        foreach (['employee', 'employer'] as $side) {
            $enabled = $profile[$side.'_pf_limit_enabled'] ?? null;
            $limit = $profile[$side.'_pf_wage_limit'] ?? null;
            if ((string) $enabled === '0' || ($enabled && ($limit === null || bccomp((string) $limit, config('pf.wage_ceiling'), 2) !== 0))) {
                $unsupported = true;
            }
        }
        if ($unsupported) {
            throw ValidationException::withMessages(['coverage' => 'The recorded company or employee settings require a PF calculation profile that is not supported yet. Review coverage, exemption, wage type, wage limits, VPF and deferred pension settings.']);
        }
        if ((string) ($profile['pension_member'] ?? '') === '0' && ($review['eps_eligible'] ?? null) === 'yes') {
            throw ValidationException::withMessages(['eps_eligible' => 'The Employee Master records no pension membership. Resolve the master record or select the reviewed non-EPS status.']);
        }
    }

    public static function applyMasterLinks(Company $company, array $data, ?Employee $employee = null): array
    {
        $profile = $data['profile'] ?? $employee?->profile ?? [];
        if (! array_key_exists('location', $profile) && isset($employee?->profile['location'])) {
            $profile['location'] = $employee->profile['location'];
        }
        foreach (self::fields('employee') as $key => $field) {
            if (empty($field['master_type']) || empty($profile[$key])) {
                continue;
            }
            $master = $company->masterRecords()->where('type', $field['master_type'])->findOrFail($profile[$key]);
            if ($field['master_type'] === 'designation') {
                $data['designation'] = $master->name;
            } elseif (isset($field['legacy_key'])) {
                $profile[$field['legacy_key']] = $master->name;
            }
        }
        if (! empty($data['location_id'])) {
            $profile['location'] = $company->masterRecords()->where('type', 'location')->findOrFail($data['location_id'])->name;
        }
        if ($profile || array_key_exists('profile', $data)) {
            $data['profile'] = $profile ?: null;
        }

        return $data;
    }

    public static function calculationSettings(array $profile, string $kind): array
    {
        $keys = $kind === 'company'
            ? ['pf_covered', 'pf_exempt', 'edli_exempt', 'pf_contribution_rate']
            : ['wages_type', 'pf_exemption_status', 'vpf_enabled', 'vpf_value', 'employee_pf_limit_enabled', 'employee_pf_wage_limit', 'employer_pf_limit_enabled', 'employer_pf_wage_limit', 'defer_pension', 'pension_member'];

        return array_filter(array_intersect_key($profile, array_flip($keys)), fn ($value) => $value !== null && $value !== '');
    }
}
