@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel mz-panel wms-skin">
<div class="content-wrapper">
    @include('wms.partials-nav')
<div class="col-12 grid-margin createtable">
              <div class="card">
                <div class="card-body">
           
                  
                        <div class="row">
                        <div class="col-md-12">
                                 <div class="wk-head"><h4 class="card-title"> View</h4><div class="wk-back">@include('partials.back-link', ['url' => route('wms-stock-take.index')])</div></div>
                        </div>
                           
                        <div class="col-md-6">
                        </div>
                    </div>
                    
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
                 @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
 
        <p class="card-description">
                
                </p>
                <div class="table-responsive">
                <form class="form-sample"  action="{{ route('wms-adjust-stock-take.store') }}" method="post" enctype="multipart/form-data" id="myForm" >
{{csrf_field()}}
    <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

<input type="hidden" name="stockTakeId" value="{{$WMSStockTake->id}}">
                  <table class="table table-hover" id="value-table">
                    <thead>
                      <tr>
                        <th>id</th>
                        <th>Bin Code</th>
                        <th>Product</th>
                        <th>Unit</th>
                        <th>Batch</th>
                        <th>Expiry</th>
                        <th>Physical Qty</th>
                        <th>Warehouse Stock</th>
                        <th>Difference</th>
                        <th>Type	</th>

                      </tr>
                    </thead>
                    <tbody>
                    @if($stockTakeDetail)
                      @foreach($stockTakeDetail as $key=>$data)
                  
                      <tr id="{{$data->id}}">
                        <input type="hidden" name="id[]" value="{{$data->id}}">
                        <td>{{$key+1}}</td>
                          <td> <input type="hidden" name="bin_id[]" value="{{ $data->bin_id }}"> @foreach($data->bins as $bin) {{$bin->name}}  @endforeach</td> 
                          <td class="name"><input type="hidden" name="product[]" value="{{$data->item_id}}"> @foreach($data->product as $product) {{$product->name}}  @endforeach</td> 
                           <td class="name"><input type="hidden" name="units[]" value="{{$data->unit}}"> @foreach($data->units as $unit) {{$unit->name}}  @endforeach</td>
                           <td class="name"><input type="hidden" name="batch[]" value="{{$data->batch}}">{{$data->batch}}</td> 
                           <td class="name"><input type="hidden" name="expiry[]" value="{{$data->expiry}}">{{$data->expiry}}</td> 
                           
                           <td class="name"><input type="hidden" name="quantity[]" value="{{$data->quantity}}">{{$data->quantity}}</td> 
                           @if($WMSStockTake->adjusted_status === 1)
                          <td class="name"><input type="hidden" name="van_stock[]" value="{{$data->warehouse_qty}}"> {{$data->warehouse_qty}}</td>
                          <td><input type="hidden" name="stock_difference[]" value="{{$data->quantity-$data->stock_deffrence}}"> {{$data->stock_deffrence}}</td>
                        @else
                         <td class="name"><input type="hidden" name="van_stock[]" value="{{$data->van_stock}}"> {{$data->van_stock}}</td>
                          <td><input type="hidden" name="stock_difference[]" value="{{$data->quantity-$data->van_stock}}"> {{$data->quantity-$data->van_stock}}</td>
                        @endif
                        <td><input type="hidden" name="type[]" value="{{$data->type}}"> {{$data->type}}	</td>
                    </tr>
                 
                      @endforeach
                      @else
                      <tr><td colspan="2">Sorry, No Records found!</td></tr>
                      @endif
                    </tbody>
                  </table>
                  <div class="submitbutton">
                    @if($WMSStockTake->adjusted_status == 0)
                      @if($WMSStockTake->status == 'Complete')
                    
                    <button type="submit" class="btn btn-primary mb-2 submit">
                     
                          Adjust
                      
                    
                      <i class="fas fa-save"></i>


</button>
@endif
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