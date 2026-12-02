<?php

namespace App\Http\Requests;

use App\Models\Company;
use App\Models\Employee;
use App\Support\IndiaGeography;
use App\Support\MasterDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('company')->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        return self::employeeRules($this->route('company'), $this->route('employee')) + [
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'family_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'remove_photo' => ['nullable', 'boolean'],
            'remove_family_photo' => ['nullable', 'boolean'],
            'save_action' => ['sometimes', Rule::in(['continue', 'close'])],
            'active_section' => ['nullable', Rule::in(array_map(fn ($index) => 'master-section-'.$index, array_keys(config('masters.employee'))))],
        ];
    }

    public function messages(): array
    {
        return self::employeeMessages();
    }

    public static function employeeMessages(): array
    {
        return ['location_id.exists' => 'Choose an active location in the company’s selected state. An existing saved location may be retained.'];
    }

    public static function employeeRules(Company $company, ?Employee $employee = null): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('employees')->where('company_id', $company->id)->ignore($employee)],
            'name' => ['required', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:80'],
            'uan' => ['nullable', 'regex:/^\d{12}$/'],
            'joined_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'left_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:joined_on', 'before_or_equal:today'],
            'basic_wage' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'pf_member' => ['required', 'boolean'],
            'location_id' => ['nullable', 'integer', IndiaGeography::locationRule($company, $employee)],
        ] + MasterDetails::rules('employee', $company, $employee);
    }

    public function after(): array
    {
        return [fn (Validator $validator) => MasterDetails::checkDatesAndNominees($validator)];
    }
}
