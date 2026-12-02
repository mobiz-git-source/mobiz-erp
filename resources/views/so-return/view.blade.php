@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>View Sales Return</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    

                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{ $message }}</p>
                    </div>
                    @endif

                   


                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label">Invoice No:{{ $salesReturn->invoice_no }}</label>
                                <div class="col-sm-8">
                                   
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group row">
                                <label class="col-sm-6 col-form-label">Customer: @foreach($salesReturn->customer as $cust){{$cust->name}} @endforeach</label>
                                <div class="col-sm-8">
                                  

                                    
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label">Date:{{ $salesReturn->in_date }}</label>
                                <div class="col-sm-8">
                                </div>
                            </div>
                        </div>
                    </div> 

                    <p class="card-description"></p>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>NO</th>
                                    <th>Product</th>
                                    <th>Return Type </th>
                                    <th>Unit</th>
                                    <th>Convert Qty</th>
                                    <th>Qty</th>
                                    <th>Stock</th>
                                    <th>Rate</th>
                                    <th>Discount</th>
                                    <th>Tax Amount</th>
                                    <th>MRP</th>
                                    <th>Total Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                            @if($salesReturn)
                                    @foreach($salesReturn->detail as $key=>$soreturn)
                                          <td>{{ $key + 1 }}</td>
                                          <td>
                                            {{ $soreturn->name }}
                                          </td>
                                          <td>
                                          {{ $soreturn->product_type }}                                          
                                          </td>
                                          <td>
                                          {{ $soreturn->unit }}
                                          </td>
                                          

                                       
                                        <td>{{ $soreturn->convert_qty }}</td>
                                        <td>{{ $soreturn->quantity }}</td>
                                        <td>{{ $soreturn->stock }}</td>
                                        <td>{{ $soreturn->rate }}</td>
                                        <td>{{ $soreturn->prodiscount }}</td>
                                        

                                        <td>{{ number_format($soreturn->tax_amt, $currencyDecimals) }}</td>
                                        <td>{{ $soreturn->mrp }}</td>
                                        <td>{{ number_format($soreturn->amount, $currencyDecimals) }}</td>
                            
                                      </tr>
                                       @endforeach
                                       @else
                                      <tr><td colspan="2">Sorry, No Records found!</td></tr>
                         @endif
                                
                              
                            </tbody>
                        </table>
                    </div>


                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function () {
        $('#value-table').DataTable();
    });
</script>
@endsection
