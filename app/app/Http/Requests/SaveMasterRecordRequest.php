<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveMasterRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('company')->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        $company = $this->route('company');
        $type = $this->route('type');
        $record = $this->route('record');
        $rules = [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('master_records')->where('company_id', $company->id)->where('type', $type)->ignore($record)],
            'name' => ['required', 'string', 'max:80'],
            'active' => ['required', 'boolean'],
        ];
        if ($type === 'location') {
            $rules += [
                'state_id' => ['required', 'integer', Rule::exists('master_records', 'id')->where('company_id', $company->id)->where('type', 'state')],
                'address' => ['nullable', 'string', 'max:1000'],
                'postal_code' => ['nullable', 'string', 'max:12'],
            ];
        }
        if (in_array($type, ['bank', 'pension_bank'], true)) {
            $rules += ['ifsc' => ['nullable', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'], 'branch' => ['nullable', 'string', 'max:80']];
        }
        if ($type === 'shift') {
            $rules += ['starts_at' => ['nullable', 'date_format:H:i'], 'ends_at' => ['nullable', 'date_format:H:i']];
        }
        if ($type === 'pay_band') {
            $rules += ['minimum_wage' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'], 'maximum_wage' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,9999999999.99', 'gte:minimum_wage']];
        }

        return $rules;
    }
}
