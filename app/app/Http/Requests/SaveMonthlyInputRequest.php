<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveMonthlyInputRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('company')->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m', 'regex:/^20\d{2}-\d{2}$/'],
            'paid_days' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:31'],
            'ncp_days' => ['required', 'integer', 'min:0', 'max:31'],
            'earned_basic' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'earned_da' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'earned_other' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'ecr_gross_wages' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'ecr_refund_advances' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            if ($this->filled('ecr_gross_wages')) {
                $entered = bcadd(bcadd((string) $this->input('earned_basic'), (string) $this->input('earned_da'), 2), (string) $this->input('earned_other'), 2);
                if (bccomp((string) $this->input('ecr_gross_wages'), $entered, 2) === -1) {
                    $validator->errors()->add('ecr_gross_wages', 'ECR gross wages cannot be below the entered earned-wage components.');
                }
            }
            $start = CarbonImmutable::createFromFormat('!Y-m', $this->input('month'));
            $employee = $this->route('employee');
            $from = $start->max($employee->joined_on);
            $to = $start->endOfMonth()->startOfDay();
            if ($employee->left_on) {
                $to = $to->min($employee->left_on);
            }
            if ($from->gt($to)) {
                $validator->errors()->add('month', 'This employee was not employed during the selected month.');

                return;
            }
            $available = (int) $from->diffInDays($to) + 1;
            if (bccomp(bcadd((string) $this->input('paid_days'), (string) $this->input('ncp_days'), 2), (string) $available, 2) === 1) {
                $validator->errors()->add('paid_days', 'Paid days plus NCP days cannot exceed '.$available.' calendar days within this employee’s employment dates.');
            }
        }];
    }
}
