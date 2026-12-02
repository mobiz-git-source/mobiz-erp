
@extends('layouts.layout')

@section('title', isset($openingPdc) ? 'Edit Supplier Opening PDC' : 'Create Supplier Opening PDC')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>{{ isset($openingPdc) ? 'Edit Supplier Opening PDC' : 'Create New Supplier Opening PDC' }}</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('opening-pdc-supplier.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
    

    <div class="d-flex justify-content-between">
        

        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#excelUploadModal">
            <i class="fas fa-file-excel"></i> Upload from Excel
        </button>
    </div>
</div>

{{-- Alerts --}}
@if ($errors->any())
<div class="alert alert-danger">
    <ul class="mb-0">
        @foreach ($errors->all() as $error)
        <li>{!! $error !!}</li>
        @endforeach
    </ul>
</div>
@endif

@if (session('error'))
<div class="alert alert-danger">{!! session('error') !!}</div>
@endif

@if (session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card-body">

<form action="{{ isset($openingPdc) ? route('opening-pdc-supplier.update', $openingPdc->id) : route('opening-pdc-supplier.store') }}" method="POST" id="openingPdcForm">
@csrf
 <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
@if(isset($openingPdc)) @method('PUT') @endif

<div class="row">

{{-- Business Partner --}}
<div class="col-md-6">
<div class="form-group">
<label>Supplier  *</label>
<select class="form-control select2" name="supplier_id" required>
<option value="">Select</option>
@foreach($businessPartners as $partner)
<option value="{{ $partner->id }}"
{{ old('supplier_id', $openingPdc->supplier_id ?? '') == $partner->id ? 'selected' : '' }}>
{{ $partner->name }}
</option>
@endforeach
</select>
</div>
</div>

{{-- Type --}}
<div class="col-md-6">
<div class="form-group">
<label>Type *</label>
<select class="form-control" name="type" id="type" required>
<option value="">Select</option>
<option value="Receipt" {{ old('type', $openingPdc->type ?? '')=='Receipt'?'selected':'' }}>Receipt</option>
<option value="Payment" {{ old('type', $openingPdc->type ?? '')=='Payment'?'selected':'' }}>Payment</option>
</select>
</div>
</div>

{{-- Date --}}
<div class="col-md-6">
<div class="form-group">
<label>Date *</label>
<input type="date" name="date" class="form-control"
value="{{ old('date', isset($openingPdc) ? $openingPdc->date->format('Y-m-d') : date('Y-m-d')) }}">
</div>
</div>

{{-- Reference --}}
<div class="col-md-6">
<div class="form-group">
<label>Reference *</label>
<input type="text" name="reference_no" class="form-control"
value="{{ old('reference_no', $openingPdc->reference_no ?? '') }}">
</div>
</div>

{{-- Amount --}}
<div class="col-md-6">
<div class="form-group">
<label>Amount *</label>
<input type="number" step="0.01" name="amount" class="form-control"
value="{{ old('amount', $openingPdc->amount ?? '') }}">
</div>
</div>

{{-- Cheque --}}
<div class="col-md-6">
<div class="form-group">
<label>Cheque No *</label>
<input type="text" name="cheque_no" id="cheque_no" class="form-control"
value="{{ old('cheque_no', $openingPdc->cheque_no ?? '') }}">
</div>
</div>

{{-- Cheque Date --}}
<div class="col-md-6">
<div class="form-group">
<label>Cheque Date *</label>
<input type="date" name="cheque_date" class="form-control"
value="{{ old('cheque_date', isset($openingPdc) ? $openingPdc->cheque_date->format('Y-m-d') : date('Y-m-d')) }}">
</div>
</div>

{{-- Bank --}}
<div class="col-md-6">
<div class="form-group">
<label>Bank *</label>
<select class="form-control select2" name="bank" id="bank_id" required>
<option value="">Select Bank</option>
@foreach($banks as $bank)
<option value="{{ $bank->id }}"
{{ old('bank', $openingPdc->bank ?? '') == $bank->id ? 'selected' : '' }}>
{{ $bank->bank_name }}
</option>
@endforeach
</select>
</div>
</div>

{{-- Remarks --}}
<div class="col-md-12">
<div class="form-group">
<label>Remarks</label>
<textarea name="remarks" class="form-control">{{ old('remarks', $openingPdc->remarks ?? '') }}</textarea>
</div>
</div>

</div>

<div class="mt-3">
<button class="btn btn-primary">Save</button>
<a href="{{ route('opening-pdc-supplier.index') }}" class="btn btn-secondary">Cancel</a>
</div>

</form>
</div>

</div>
</div>
</div>
</div>

{{-- Excel Upload Modal --}}
<div class="modal fade" id="excelUploadModal">
<div class="modal-dialog">
<form action="{{ route('opening-pdc-supplier.preview') }}" method="POST" enctype="multipart/form-data">
@csrf
<div class="modal-content">
<div class="modal-header">
<h5>Upload Excel</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">
<input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
</div>

<div class="modal-footer">
<button class="btn btn-primary">Preview</button>
</div>

</div>
</form>
</div>
</div>

@endsection

@push('scripts')
<script>
$(function(){

$('.select2').select2({ theme:'bootstrap4' });

$('#openingPdcForm').validate({
rules:{
supplier_id:'required',
type:'required',
date:'required',
reference_no:'required',
amount:{required:true,number:true,min:0.01},
cheque_no:'required',
cheque_date:'required',
bank:'required'
}
});

});
</script>
@endpush