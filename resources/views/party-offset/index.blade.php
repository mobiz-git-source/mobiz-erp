@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Party Offsets (Supplier / Customer Contra)</h1></div><div class="mz-right"><a class="mz-hb" href="{{ route('soa-contra') }}"><i class="mdi mdi-file-document-outline"></i> Contra statement</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12" style="text-align:right">
                            <a href="{{ route('party-offset.create') }}" class="btn btn-primary mb-2">
                                <i class="fa fa-plus"></i> New Offset
                            </a>
                        </div>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr class="bg-secondary text-white">
                                    <th>Voucher No</th>
                                    <th>Date</th>
                                    <th>Supplier</th>
                                    <th>Customer</th>
                                    <th>Narration</th>
                                    <th style="text-align:right">Amount</th>
                                    <th>Status</th>
                                    <th style="width: 220px">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($offsets as $offset)
                                    <tr>
                                        <td>{{ $offset->voucher_no }}</td>
                                        <td>{{ sys_date($offset->in_date) }}</td>
                                        <td>{{ $offset->supplierCustomer->supplier->name ?? '-' }}</td>
                                        <td>{{ $offset->supplierCustomer->customer->name ?? '-' }}</td>
                                        <td>{{ $offset->narration }}</td>
                                        <td style="text-align:right">{{ number_format($offset->amount,  $currencyDecimals) }}</td>
                                        <td>
                                            @if($offset->status == 1)
                                                <span class="badge badge-warning">Draft</span>
                                            @elseif($offset->status == 2)
                                                <span class="badge badge-success">Confirmed</span>
                                            @else
                                                <span class="badge badge-danger">Reversed</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($offset->status == 1)
                                                <a href="{{ route('party-offset.edit', $offset->id) }}" class="btn btn-sm btn-primary">Review &amp; Confirm</a>
                                            @endif
                                            @if($offset->status == 2)
                                                <a href="{{ route('party-offset.print', $offset->id) }}" target="_blank" class="btn btn-sm btn-info">Print</a>
                                                <a href="{{ route('soa-contra', ['link_id' => $offset->supplier_customer_id]) }}" class="btn btn-sm btn-light" title="Statement for this customer and supplier">Statement</a>
                                                <button type="button" class="btn btn-sm btn-danger"
                                                        onclick="document.getElementById('reverse-form-{{ $offset->id }}').style.display='inline-block'">
                                                    Reverse
                                                </button>
                                                <span id="reverse-form-{{ $offset->id }}" style="display:none">
                                                    <form method="POST" action="{{ route('party-offset.destroyWithReason', $offset->id) }}" style="display:inline"
                                                          onsubmit="return confirm('This reverses BOTH the payable and receivable sides together. Continue?')">
                                                        @csrf
                                                        <input type="text" name="cancel_reason" placeholder="Reason" required
                                                               style="width:120px; display:inline-block" class="form-control form-control-sm d-inline">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Confirm Reverse</button>
                                                    </form>
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center">No offsets found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
