@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Stock take</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
           
                  
                        
                    
                    <div class="row">
                    <br>
                   </div>
                
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
          
        </div>
              
        <p class="card-description">
                
                </p>
                <div class="table-responsive">
                <form class="form-sample"  action="{{ route('stock-tacke.store') }}" method="post" enctype="multipart/form-data" id="myForm" >
{{csrf_field()}}
 <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
<input type="hidden" name="stockTakeId" value="{{$stockTakeId}}">
                  <table class="table table-hover" id="value-table">
                    <thead>
                      <tr>
                        <th>Product</th>
                        <th>Unit</th>
                        <th>Physical Qty</th>
                        <th>Van Stock</th>
                        <th>Difference</th>
                      </tr>
                    </thead>
                    <tbody>
                    @if($stockTakeDetail)
                      @foreach($stockTakeDetail as $key=>$data)
                      <tr id="{{$data->id}}">
                         <input type="hidden" name="id[]" value="{{$data->id}}">
                          <td class="name"><input type="hidden" name="product[]" value="{{$data->item_id}}"> @foreach($data->product as $product) {{$product->name}}  @endforeach</td> 
                           <td class="name"><input type="hidden" name="units[]" value="{{$data->unit}}"> @foreach($data->units as $unit) {{$unit->name}}  @endforeach</td>
                           <td class="name"><input type="hidden" name="quantity[]" value="{{$data->quantity}}">{{$data->quantity}}</td> 

                            @if($stockTake->adjusted_status === 1 || $stockTake->status == 'Cancelled')
                          <td class="name"><input type="hidden" name="van_stock[]" value="{{$data->vanstock_qty}}"> {{$data->vanstock_qty}}</td>
                          <td><input type="hidden" name="stock_difference[]" value="{{$data->quantity-$data->stock_deffrence}}"> {{$data->stock_deffrence}}</td>
                        @else
                         <td class="name"><input type="hidden" name="van_stock[]" value="{{$data->van_stock}}"> {{$data->van_stock}}</td>
                          <td><input type="hidden" name="stock_difference[]" value="{{$data->quantity-$data->van_stock}}"> {{$data->quantity-$data->van_stock}}</td>
                        @endif
                    </tr>
                      @endforeach
                      @else
                      <tr><td colspan="5">Sorry, No Records found!</td></tr>
                      @endif
                    </tbody>
                  </table>
                  <div class="submitbutton">
                    {{-- Show Adjust button only if status is not cancelled and adjustment is pending --}}
                    @if($stockTake->status != 'Cancelled' && $stockTake->adjusted_status == 0)
                    <button type="submit" class="btn btn-primary mb-2 submit">
                        Adjust <i class="fas fa-save"></i>
                    </button>
                    @endif
                    
                    {{-- Show cancelled message if cancelled --}}
                    @if($stockTake->status == 'Cancelled')
                    <div class="alert alert-warning">
                        This stock take has been cancelled.
                    </div>
                    @endif
                    </div>
</form>
                </div>
            
                </div>
              </div>
            </div>
          </div>
            </div>
               
@endsection
@section('script')

@endsection