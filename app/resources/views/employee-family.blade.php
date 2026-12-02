@php($family = old('profile.family', data_get($employee->profile, 'family', [])) ?? [])
<div data-family-editor data-next-index="{{ count($family) ? max(array_keys($family)) + 1 : 0 }}">
<p>Record family members and nominee shares. This register does not submit an EPFO nomination. Up to 20 members; total PF shares cannot exceed 100%.</p>
<div data-family-rows>
@foreach($family as $index => $member)
@include('employee-family-row', ['index' => $index, 'member' => $member])
@endforeach
</div>
<button type="button" class="button secondary" data-family-add>＋ Add family member</button>
<template data-family-template>@include('employee-family-row', ['index' => '__INDEX__', 'member' => []])</template>
</div>
