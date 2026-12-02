@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Notification rules</h1><p>Who is told when a document reaches a stage</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('notification-rule.create') }}"><i class="mdi mdi-plus"></i> New rule</a></div></div>
      <div class="mz-card">
        <div class="skin-body">



@if($message = Session::get('success'))
<div class="alert alert-success">{{ $message }}</div>
@endif

<div class="table-responsive">
<table class="table table-hover" id="value-table">
<thead>
<tr>
<th>No</th><th>Module</th><th>Stage</th><th>Type</th><th>Channel</th><th>Status</th><th>Action</th>
</tr>
</thead>
<tbody>
@foreach($rules as $key=>$r)
<tr>
<td>{{ $key+1 }}</td>
<td>{{ $r->module }}</td>
<td>{{ $r->stage }}</td>
<td>{{ $r->notify_type }}</td>
<td>{{ $r->channel }}</td>
<td>{!! $r->is_active ? '<label class="btn btn-success">Active</label>' : '<label class="btn btn-danger">Inactive</label>' !!}</td>
<td>
<form action="{{ route('notification-rule.destroy',$r->id) }}" method="post">
<a class="btn btn-minier btn-warning" href="{{ route('notification-rule.edit',$r->id) }}"><i class="fa fa-edit"></i></a>
@csrf @method('DELETE')
                            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

<button class="btn btn-danger"><i class="fa fa-trash"></i></button>
</form>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>

</div></div></div></div></div>

@endsection

@section('script')
<script>
$('#value-table').DataTable();
</script>
@endsection
