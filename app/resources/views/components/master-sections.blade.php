@props(['kind', 'model'])
<div data-master-sections>
<nav class="master-tabs" aria-label="{{ ucfirst($kind) }} details sections">@foreach(config('masters.'.$kind) as $index => $section)<a data-master-tab href="#master-section-{{ $index }}">{{ $section['title'] }}</a>@endforeach</nav>
@foreach(config('masters.'.$kind) as $index => $section)
@php
    $sectionHasErrors = collect($section['fields'])->contains(fn ($field) => $errors->has(($field['core'] ?? false) ? $field['key'] : 'profile.'.$field['key']));
    if ($kind === 'company' && $index === 0) { $sectionHasErrors = $sectionHasErrors || $errors->hasAny(['state_id', 'state_code']); }
    if ($kind === 'employee' && $index === 0) { $sectionHasErrors = $sectionHasErrors || $errors->hasAny(['photo', 'remove_photo', 'location_id', 'profile']); }
    if ($kind === 'employee' && $section['title'] === 'Family Details') { $sectionHasErrors = $sectionHasErrors || $errors->has('profile.family*') || $errors->hasAny(['family_photo', 'remove_family_photo']); }
@endphp
<section id="master-section-{{ $index }}" class="panel form-panel master-section" @if($sectionHasErrors) data-has-errors @endif><div class="section-intro"><span class="section-number">{{ sprintf('%02d', $index + 1) }}</span><div><h2>{{ $section['title'] }}</h2><p>{{ $index === 0 ? 'Keep existing codes for continuity. Optional details can be completed later.' : 'Record the details verified in your company records.' }}</p></div></div>
<div class="form-grid">@foreach($section['fields'] as $field)@if($kind === 'employee' && $field['key'] === 'location')@include('master-location-select', ['model' => $model, 'kind' => 'employee'])@elseif($kind === 'company' && $field['key'] === 'city')@include('master-location-select', ['model' => $model, 'kind' => 'company'])@include('company-city-select', ['company' => $model])@else<x-master-field :field="$field" :model="$model"/>@endif @endforeach</div>
@if($kind === 'employee' && in_array($section['title'], ['General Info', 'Family Details']))
@php($photoKind = $section['title'] === 'General Info' ? 'photo' : 'family_photo')
<div class="master-photo"><div class="field"><label for="{{ $photoKind }}">{{ $photoKind === 'photo' ? 'Employee photograph' : 'Family photograph' }}</label><input id="{{ $photoKind }}" type="file" name="{{ $photoKind }}" accept="image/jpeg,image/png"><small>JPG or PNG, up to 2 MB. Visible only to this company’s owner.</small></div>@if($model->exists && $model->{$photoKind.'_path'})<img src="{{ route('employees.photo', [$model->company_id, $model, $photoKind]) }}" alt="{{ $photoKind === 'photo' ? 'Employee photograph' : 'Family photograph' }}"><label><input type="checkbox" name="remove_{{ $photoKind }}" value="1"> Remove saved photograph</label>@endif</div>
@endif
@if($kind === 'employee' && $section['title'] === 'Family Details')
@include('employee-family', ['employee' => $model])
@endif
@if(in_array($section['title'], ['PF/ESIC Code Details', 'PF/ESIC Info', 'Exemptions']))<p class="master-note">These are master records. PF review uses the supported calculation profile and requires explicit monthly review. Unsupported exemptions, voluntary contributions or wage limits must be resolved before calculation. ESIC, professional tax and LWF calculations are not yet available.</p>@endif
@if($section['title'] === 'KYC')<p class="master-note">Status is recorded manually. No verification with Aadhaar, PAN, bank or government services is performed.</p>@endif
</section>
@endforeach
</div>
