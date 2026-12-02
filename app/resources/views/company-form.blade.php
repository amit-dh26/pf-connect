@extends('layout')
@section('title', $company->exists ? 'Edit company' : 'New company')
@section('content')
<a class="back-link" href="{{ route('dashboard') }}">← All companies</a>
<div class="page-heading"><div><div class="eyebrow">COMPANY MASTER</div><h1>{{ $company->exists ? 'Company details' : 'Add a company' }}</h1><p>The starting point for your employee and payroll records.</p></div><span class="step-indicator">01 <span>/ COMPANY SETUP</span></span></div>
<form method="post" action="{{ $company->exists ? route('companies.update', $company) : route('companies.store') }}" class="entry-form">@csrf @if($company->exists)@method('PUT')@endif
<x-master-sections kind="company" :model="$company"/>
<div class="form-actions"><span><span class="required">*</span> Required fields</span><div><a class="button secondary" href="{{ route('dashboard') }}">Cancel</a><button class="button primary">Save company <span>→</span></button></div></div></form>
@endsection
