<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SavePfReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('company')->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        $member = $this->input('coverage') === 'member';
        $wages = [$member ? 'required' : 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.config('pf.wage_ceiling')];

        return [
            'month' => ['required', 'date_format:Y-m', 'regex:/^20\d{2}-\d{2}$/'],
            'coverage' => ['required', Rule::in(['member', 'excluded'])],
            'eps_eligible' => [Rule::requiredIf($member), 'nullable', Rule::in(['yes', 'no'])],
            'epf_wages' => $wages,
            'eps_wages' => $wages,
            'edli_wages' => $wages,
            'review_note' => ['required', 'string', 'min:5', 'max:1000'],
            'confirmed' => ['accepted'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || $this->input('coverage') !== 'member') {
                return;
            }
            $epf = (string) $this->input('epf_wages');
            $eps = (string) $this->input('eps_wages');
            $edli = (string) $this->input('edli_wages');
            if (bccomp($eps, $epf, 2) === 1) {
                $validator->errors()->add('eps_wages', 'EPS wages cannot exceed EPF wages in this standard profile.');
            }
            if (bccomp($edli, $epf, 2) === 1) {
                $validator->errors()->add('edli_wages', 'EDLI wages cannot exceed EPF wages in this standard profile.');
            }
            if ($this->input('eps_eligible') === 'no' && bccomp($eps, '0', 2) !== 0) {
                $validator->errors()->add('eps_wages', 'EPS wages must be zero when the employee is not EPS eligible.');
            }
            if ($this->input('eps_eligible') === 'yes' && bccomp($epf, '0', 2) === 1 && bccomp($eps, '0', 2) === 0) {
                $validator->errors()->add('eps_wages', 'Enter the reviewed EPS wages for this eligible employee.');
            }
        }];
    }
}
