<div class="family-member" data-family-row><div class="panel-heading"><h3>Family member</h3><button type="button" class="button secondary small" data-family-remove>Remove</button></div><div class="form-grid">
@foreach(['name' => 'Name', 'relation' => 'Relationship', 'date_of_birth' => 'Date of birth', 'pf_share' => 'PF share (%)'] as $key => $label)
<div class="field"><label>{{ $label }} @if(in_array($key, ['name', 'relation']))<span class="required">*</span>@endif<input name="profile[family][{{ $index }}][{{ $key }}]" value="{{ $member[$key] ?? '' }}" type="{{ $key === 'date_of_birth' ? 'date' : ($key === 'pf_share' ? 'number' : 'text') }}" @required(in_array($key, ['name', 'relation'])) @if($key === 'pf_share') min="0" max="100" step="0.01" @else maxlength="{{ $key === 'relation' ? 60 : 150 }}" @endif></label></div>
@endforeach
@foreach(['gender' => 'Gender', 'is_family' => 'Family member', 'pf_nominee' => 'PF nominee', 'pension_nominee' => 'Pension nominee'] as $key => $label)
<div class="field"><label>{{ $label }}<select name="profile[family][{{ $index }}][{{ $key }}]"><option value="">Not recorded</option>@foreach($key === 'gender' ? ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] : ['1' => 'Yes', '0' => 'No'] as $value => $option)<option value="{{ $value }}" @selected(isset($member[$key]) && (string)$member[$key] === (string)$value)>{{ $option }}</option>@endforeach</select></label></div>
@endforeach
</div></div>
