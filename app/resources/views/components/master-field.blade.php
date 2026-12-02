@props(['field', 'model'])
@php
    $core = $field['core'] ?? false;
    $key = $field['key'];
    $name = $core ? $key : 'profile['.$key.']';
    $errorKey = $core ? $key : 'profile.'.$key;
    $value = old($errorKey, $core ? $model->{$key} : data_get($model->profile, $key));
    if ($value instanceof \DateTimeInterface) { $value = $value->format('Y-m-d'); }
    if (is_bool($value)) { $value = (int) $value; }
    if (isset($field['master_type'])) {
        $companyId = $model->company_id;
        $options = \App\Models\MasterRecord::where('company_id', $companyId)->where('type', $field['master_type'])->where(fn ($query) => $query->where('active', true)->when($value, fn ($query) => $query->orWhere('id', $value)))->orderBy('name')->get();
        $field['options'] = $options->mapWithKeys(fn ($option) => [$option->id => $option->code.' · '.$option->name.($option->active ? '' : ' (inactive)')])->all();
    }
    $required = $core && in_array($key, ['code', 'name', 'joined_on', 'basic_wage', 'pf_member']);
@endphp
<div class="field {{ $field['type'] === 'textarea' ? 'full-width' : '' }}">
<label for="master-{{ $key }}">{{ $field['label'] }} @if($required)<span class="required">*</span>@endif</label>
@if($field['type'] === 'select')
<select id="master-{{ $key }}" name="{{ $name }}" @required($required) @if($errors->has($errorKey)) aria-invalid="true" @endif><option value="">{{ $required ? 'Select…' : 'Not recorded' }}</option>@foreach($field['options'] as $option => $label)<option value="{{ $option }}" @selected((string)$value === (string)$option && $value !== null)>{{ $label }}</option>@endforeach</select>
@elseif($field['type'] === 'textarea')
<textarea id="master-{{ $key }}" name="{{ $name }}" rows="3" maxlength="{{ $field['max'] }}" @if($errors->has($errorKey)) aria-invalid="true" @endif>{{ $value }}</textarea>
@else
<input id="master-{{ $key }}" name="{{ $name }}" type="{{ $field['type'] === 'integer' ? 'number' : $field['type'] }}" value="{{ $value }}" @required($required) @if(in_array($field['type'], ['number', 'integer'])) min="0" step="{{ $field['type'] === 'integer' ? '1' : '0.01' }}" @else maxlength="{{ $field['max'] }}" @endif @if($errors->has($errorKey)) aria-invalid="true" @endif>
@endif
@if(isset($field['master_type']))<small>Optional link to this company’s master list. Existing free-text details remain when no link is selected.</small>@endif
@error($errorKey)<small class="field-error">{{ $message }}</small>@enderror
@if($key === 'basic_wage')<small>Monthly basic wage used by the current monthly-input workflow. Daily/hourly wage calculations require a separate payroll profile.</small>@endif
@if($key === 'uan')<small>12 digits; preserve leading zeros. Universal ID / employee code is a separate internal identifier.</small>@endif
</div>
