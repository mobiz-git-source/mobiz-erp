@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Van Transfer Details</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('van-transfer-report')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                        
                    </div>
                 </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                               
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                            <label> <strong>{{ $vanTransfar->invoice_no }}</strong></label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                            <label><strong>User:</strong> 
                                       @if($vanTransfar->user->isNotEmpty())
                                     {{ $vanTransfar->user->first()->name }}
   
                                       @endif
                               </label>
                            </div>
                        </div>
                        
                    </div>

                    <div class="row">
                        
                       
                       
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Product Name</th>
                                    <th>Unit</th>
                                    <th>Quantity</th>
                                    <th>Convert Quantity</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($vanTransfar->detail as $key => $detail)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        <td>{{ $detail->product ? $detail->product->name : 'No Product Found' }}</td>
                                        <td>{{ $detail->unit }}</td>
                                        <td>{{ $detail->quantity }}</td>
                                        <td>{{ $detail->convert_qty }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
