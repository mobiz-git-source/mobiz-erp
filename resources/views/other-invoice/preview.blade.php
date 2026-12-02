@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Opening Balance Preview</h1></div><div class="mz-right"></div></div>
      <div class="mz-card skin-body">

<h4>Opening Balance Preview</h4>

<form method="POST" action="{{ route('confirmOpeningBalance') }}">
@csrf

<table class="table table-bordered">

<thead>
<tr>
    <th>Date</th>
    <th>Invoice</th>
    <th>Customer</th>
    <th>DR</th>
    <th>CR</th>
    <th>Status</th>
    <th>Error</th>
</tr>
</thead>

<tbody>

@foreach($preview as $row)

<tr>

<td>{{ $row['invoice_date'] }}</td>
<td>{{ $row['invoice_no'] }}</td>
<td>{{ $row['customer_name'] }}</td>
<td>{{ $row['dr_amount'] }}</td>
<td>{{ $row['cr_amount'] }}</td>

<td>
@if($row['status'] == 'Valid')
<span class="badge badge-success">Valid</span>
@else
<span class="badge badge-danger">Error</span>
@endif
</td>

<td>{{ $row['errors'] }}</td>

</tr>

@endforeach

</tbody>

</table>
<br>
<button type="submit" class="btn btn-primary">
   Upload
</button>

<a href="{{ route('other-invoice.create') }}"
class="btn btn-light">
Cancel
</a>

</form>

</div>
</div>

</div>
</div>

@endsection