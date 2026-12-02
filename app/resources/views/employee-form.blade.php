@extends('layout')
@section('title', $employee->exists ? 'Edit employee' : 'New employee')
@section('content')
<a class="back-link" href="{{ route('employees.index', $company) }}">← Browse Employee Master</a>
<div class="page-heading"><div><div class="eyebrow">{{ $company->code }} / EMPLOYEE MASTER</div><h1>{{ $employee->exists ? 'Employee details' : 'Add an employee' }}</h1><p>{{ $company->name }} <span class="inline-dot">·</span> Required fields are marked with an asterisk.</p></div></div>
@php
    $selectedSection = old('active_section', $activeSection);
    $allowedSections = array_map(fn ($index) => 'master-section-'.$index, array_keys(config('masters.employee')));
    $selectedSection = in_array($selectedSection, $allowedSections, true) ? $selectedSection : $activeSection;
@endphp
@if($employee->exists)
<nav class="employee-navigation" aria-label="Employee navigation">
<div>@if($previousEmployee)<a class="employee-neighbor" data-employee-nav href="{{ route('employees.edit', ['company' => $company, 'employee' => $previousEmployee, 'section' => $selectedSection]) }}"><small>← Previous employee · {{ $previousEmployee->code }}</small><strong>{{ $previousEmployee->name }}</strong></a>@endif</div>
<div class="employee-current"><small>Editing employee</small><strong>{{ $employee->name }}</strong><span>{{ $employee->code }}</span></div>
<div>@if($nextEmployee)<a class="employee-neighbor next" data-employee-nav href="{{ route('employees.edit', ['company' => $company, 'employee' => $nextEmployee, 'section' => $selectedSection]) }}"><small>Next employee · {{ $nextEmployee->code }} →</small><strong>{{ $nextEmployee->name }}</strong></a>@endif</div>
</nav>
@endif
<form data-employee-edit data-unsaved="{{ session()->hasOldInput() ? 'true' : 'false' }}" method="post" enctype="multipart/form-data" action="{{ $employee->exists ? route('employees.update', [$company, $employee]) : route('employees.store', $company) }}" class="entry-form">@csrf @if($employee->exists)@method('PUT')@endif
<input type="hidden" name="active_section" value="{{ $selectedSection }}">
<x-master-sections kind="employee" :model="$employee"/>
<div class="form-actions"><span><span class="required">*</span> Required fields</span><div><a class="button secondary" href="{{ route('employees.index', $company) }}">Cancel</a><button class="button primary" type="submit" name="save_action" value="continue">Save &amp; Continue Editing</button><button class="button secondary" type="submit" name="save_action" value="close">Save &amp; Close</button></div></div></form>
@endsection
