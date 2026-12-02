@php
    $linkKey = $kind === 'company' ? 'state_id' : 'location_id';
    $linkType = $kind === 'company' ? 'state' : 'location';
    $companyId = $kind === 'company' ? $model->id : $model->company_id;
    $current = filter_var(old($linkKey, $model->{$linkKey}), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
@endphp
@if($kind === 'company' && !$model->exists)
@php
    $catalog = app(\App\Support\IndiaGeography::class)->states();
@endphp
<div class="field"><label for="state_code">State / Union territory</label><select id="state_code" name="state_code" @if($errors->has('state_code')) aria-invalid="true" @endif><option value="">Select state / union territory</option>@foreach($catalog as $code => $state)<option value="{{ $code }}" @selected(old('state_code') === $code)>{{ $state['name'] }}</option>@endforeach</select>@error('state_code')<small class="field-error">{{ $message }}</small>@enderror<small>Save the company first to manage its state and location masters.</small></div>
@elseif($companyId)
@php
    $ownerCompany = $kind === 'company' ? $model : $model->company;
    $options = \App\Models\MasterRecord::where('company_id', $companyId)->where('type', $linkType)->where(fn ($query) => $query->where('active', true)->when($current, fn ($query) => $query->orWhere('id', $current)));
    if ($kind === 'employee') {
        $savedLocation = $model->location_id;
        $options->where(function ($query) use ($ownerCompany, $savedLocation) {
            if ($ownerCompany->state_id) { $query->where('state_id', $ownerCompany->state_id); }
            else { $query->whereRaw('1 = 0'); }
            if ($savedLocation) { $query->orWhere('id', $savedLocation); }
        });
    }
    $options = $options->with('state')->orderBy('name')->get();
    $mismatch = $kind === 'employee' && $model->location && $model->location->state_id !== $ownerCompany->state_id;
@endphp
<div class="field"><label for="{{ $linkKey }}">{{ $kind === 'company' ? 'State / Union territory' : 'Location / City' }}</label><select id="{{ $linkKey }}" name="{{ $linkKey }}" @if($errors->has($linkKey)) aria-invalid="true" @endif><option value="">{{ $kind === 'employee' && !$ownerCompany->state_id ? 'Select the company state first' : 'Select '.$linkType }}</option>@foreach($options as $option)<option value="{{ $option->id }}" @selected((string)$current === (string)$option->id)>{{ $option->name }}{{ $option->state ? ' — '.$option->state->name : '' }}{{ $option->active ? '' : ' (inactive)' }}{{ $kind === 'employee' && $option->state_id !== $ownerCompany->state_id ? ' (existing location outside company state)' : '' }}</option>@endforeach</select><small><a class="text-link" href="{{ route('master-records.index', [$companyId, $linkType]) }}">Manage {{ $linkType }} master ↗</a>@if($kind === 'employee') · Locations for {{ $ownerCompany->state?->name ?? 'the company’s selected state' }} only.@endif</small>@if($mismatch)<small class="field-error">This saved location is outside the company’s selected state. It has been retained; any replacement must belong to the selected state.</small>@endif @error($linkKey)<small class="field-error">{{ $message }}</small>@enderror</div>
@else
<p class="master-note">Save the company first to manage its state and location masters.</p>
@endif
