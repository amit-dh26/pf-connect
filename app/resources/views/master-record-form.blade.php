@extends('layout')
@section('title', 'Edit '.config('master_lists.'.$type))
@section('content')
<a class="back-link" href="{{ route('master-records.index', [$company, $type]) }}">← {{ config('master_lists.'.$type) }}</a><div class="page-heading"><div><div class="eyebrow">{{ $company->code }} / FILE</div><h1>Edit {{ $record->code }}</h1><p>Record ID: {{ $record->id }} · Use this ID in extended employee CSV links. Deactivate records instead of deleting them. Existing employee links are retained.</p></div></div><section class="panel form-panel"><form method="post" action="{{ route('master-records.update', [$company, $type, $record]) }}">@csrf @method('PUT')@include('master-record-fields')<div class="form-actions"><a class="button secondary" href="{{ route('master-records.index', [$company, $type]) }}">Cancel</a><button class="button primary">Save changes</button></div></form></section>
@endsection
