@php
    $currentCity = old('city', $company->city);
    if ($company->exists) {
        $stateKey = old('state_id', $company->state_id);
        $cityMap = $company->masterRecords()->where('type', 'location')->where('active', true)->orderBy('name')->get()->groupBy('state_id')->map(fn ($items) => $items->pluck('name')->unique()->values())->all();
        $stateField = 'state_id';
    } else {
        $stateKey = old('state_code');
        $cityMap = collect(app(\App\Support\IndiaGeography::class)->states())->map(fn ($state) => $state['cities'])->all();
        $stateField = 'state_code';
    }
    $stateKey = is_scalar($stateKey) ? (string) $stateKey : '';
    $currentCity = is_string($currentCity) ? $currentCity : '';
    $cities = $cityMap[$stateKey] ?? [];
    $cities = collect($cities)->all();
    $legacyCity = $company->exists && $company->city && !in_array($company->city, $cities, true);
@endphp
<div class="field" data-company-cities data-state-field="{{ $stateField }}" data-saved-city="{{ $company->city }}"><label for="master-city">City / Location</label><select id="master-city" name="city" @if($errors->has('city')) aria-invalid="true" @endif><option value="">Select a city / location</option>@if($legacyCity)<option value="{{ $company->city }}" @selected($currentCity === $company->city)>{{ $company->city }} (existing value; review for selected state)</option>@endif @foreach($cities as $city)<option value="{{ $city }}" @selected($currentCity === $city)>{{ $city }}</option>@endforeach</select><small>Choose a state first. Custom locations can be added in this company’s Location Master.</small>@error('city')<small class="field-error">{{ $message }}</small>@enderror<script type="application/json" data-city-options>@json($cityMap)</script></div>
