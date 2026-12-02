<?php

namespace App\Http\Requests;

use App\Support\IndiaGeography;
use App\Support\MasterDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('companies')->where('user_id', $this->user()->id)->ignore($this->route('company'))],
            'name' => ['required', 'string', 'max:150'],
            'pf_code' => ['nullable', 'string', 'max:40'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:1000'],
            'state_code' => $this->route('company') ? ['prohibited'] : ['nullable', Rule::in(array_keys(app(IndiaGeography::class)->states()))],
            'state_id' => $this->route('company')
                ? ['nullable', 'integer', Rule::exists('master_records', 'id')->where('company_id', $this->route('company')->id)->where('type', 'state')->where(fn ($query) => $query->where('active', true)->when($this->route('company')->state_id, fn ($query) => $query->orWhere('id', $this->route('company')->state_id)))]
                : ['prohibited'],
        ] + MasterDetails::rules('company');
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('city')) {
                return;
            }
            $company = $this->route('company');
            if ($company && $this->input('city') === $company->city) {
                return;
            }
            if ($company) {
                $stateId = $this->exists('state_id') ? $this->input('state_id') : $company->state_id;
                if (! $stateId) {
                    return;
                }
                $valid = $company->masterRecords()->where('type', 'location')->where('state_id', $stateId)->where('active', true)->where('name', $this->input('city'))->exists();
            } else {
                $state = app(IndiaGeography::class)->states()[$this->input('state_code')] ?? null;
                if (! $state) {
                    return;
                }
                $valid = in_array($this->input('city'), $state['cities'], true);
            }
            if (! $valid) {
                $validator->errors()->add('city', 'Choose a city/location belonging to the selected state. Add a custom location in Location Master if needed.');
            }
        }];
    }
}
