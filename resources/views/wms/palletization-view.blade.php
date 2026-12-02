@extends('layouts.layout') 
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
           <div class="col-12 grid-margin createtable">
        <div class="card">
            <div class="card-body">
                <div class="wk-head"><h4 class="card-title">Palletization Details: {{ $palletization->pallet_no }}</h4><div class="wk-back">@include('partials.back-link', ['url' => route('palletizations.index')])</div></div>

                

                <h5>Details</h5>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>OB Reference</th>
                            <th>Type</th>
                            <th>Product/Carton</th>
                            <th>Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($palletization->details as $d)
                        <tr>
                            <td>{{ $d->ob_reference_no }}</td>
                            <td>{{ $d->type }}</td>
                             <td>{{ $d->product->name ?? $d->barcode }}</td>
                           
                             <td>{{ $d->qty }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <a href="{{ route('palletizations.index') }}" class="btn btn-secondary mt-3">Back</a>
            </div>
        </div>
    </div>
</div>
</div>

@endsection
