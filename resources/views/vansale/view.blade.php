@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>{{ $recordType === 'return' ? 'Sales Return' : 'Invoice' }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-sucess">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    @if(!$vansale)
                        <div class="alert alert-danger">Record not found.</div>
                    @else

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label font-weight-bold">Invoice No:</label>
                                <div class="col-sm-8">
                                    <label class="col-form-label">{{ $vansale->invoice_no }}</label>
                                </div>
                            </div>
                        </div>

                        @if($recordType === 'invoice')
                            <div class="col-md-4">
                                <div class="form-group row">
                                    <label class="col-sm-4 col-form-label font-weight-bold">Van:</label>
                                    <div class="col-sm-8">
                                        <label class="col-form-label">
                                            @foreach($vansale->van as $van_detail)
                                                {{ $van_detail->name ?? 'N/A' }}
                                            @endforeach
                                        </label>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="col-md-4">
                                <div class="form-group row">
                                    <label class="col-sm-4 col-form-label font-weight-bold">Return Date:</label>
                                    <div class="col-sm-8">
                                        <label class="col-form-label">{{ $vansale->in_date ?? $vansale->in_date }}</label>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="col-md-4">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label font-weight-bold">User:</label>
                                <div class="col-sm-8">
                                    <label class="col-form-label">
                                        @if($recordType === 'return')
                                            {{ optional($vansale->user->first())->name ?? 'N/A' }}
                                        @else
                                            @foreach($vansale->user as $user)
                                                {{ $user->name ?? 'N/A' }}
                                            @endforeach
                                        @endif
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label font-weight-bold">Customer:</label>
                                <div class="col-sm-8">
                                    <label class="col-form-label">
                                        @if($recordType === 'return')
                                            {{ optional($vansale->cust)->name ?? 'N/A' }}
                                        @else
                                            {{ optional($vansale->cust)->name ?? 'N/A' }}
                                        @endif
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label font-weight-bold">Date:</label>
                                <div class="col-sm-8">
                                    <label class="col-form-label">{{ $vansale->in_date }}</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label font-weight-bold">Grand Total:</label>
                                <div class="col-sm-8">
                                    <label class="col-form-label text-primary font-weight-bold">
                                        {{ number_format($vansale->grand_total, $currencyDecimals) }}
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>NO</th>
                                    <th>Product</th>
                                    <th>Unit</th>
                                    <th>Qty</th>
                                    <th>Type</th>
                                    <th>Rate</th>
                                    @if($recordType === 'return')
                                        <th>Discount</th>
                                        <th>Sub Total</th>
                                        <th>Vat</th>
                                        <th>Amount</th>
                                    @else
                                        <th>Total</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                            @if($recordType === 'return')
                                @forelse($vansale->soreturndetail as $key => $d)
                                    <tr id="{{ $d->id }}">
                                        <td>{{ $key + 1 }}</td>
                                        <td>{{ optional($d->product->first())->name ?? 'N/A' }}</td>
                                        <td>{{ optional($d->unitData)->name ?? 'N/A' }}</td>
                                        <td>{{ $d->quantity }}</td>
                                        <td>{{ optional($d->returntype->first())->name ?? ($d->product_type ?? '-') }}</td>
                                        <td>{{ number_format((float) $d->rate, $currencyDecimals) }}</td>
                                        <td>{{ number_format((float) $d->prodiscount, $currencyDecimals) }}</td>
                                        <td>{{ number_format((float) $d->taxable, $currencyDecimals) }}</td>
                                        <td>{{ number_format((float) $d->tax_amt, $currencyDecimals) }}</td>
                                        <td>{{ number_format((float) $d->amount, $currencyDecimals) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10" class="text-center">Sorry, No Records found!</td></tr>
                                @endforelse
                            @else
                                @forelse($vansale->goodsoutdetail as $key => $van)
                                    <tr id="{{ $van->id }}">
                                        <td>{{ $key + 1 }}</td>
                                        <td class="name">{{ $van->prodt->name ?? 'N/A' }}</td>
                                        <td class="name">{{ $van->unitRel->name ?? 'N/A' }}</td>
                                        <td class="name">{{ $van->quantity }}</td>
                                        <td>{{ $van->product_type }}</td>
                                        <td class="name">{{ $van->mrp }}</td>
                                        <td class="name">{{ $van->amount }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center">Sorry, No Records found!</td></tr>
                                @endforelse
                            @endif
                            </tbody>
                        </table>
                    </div>

                    @endif

                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function () {
        // nothing to init
    });
</script>
@endsection