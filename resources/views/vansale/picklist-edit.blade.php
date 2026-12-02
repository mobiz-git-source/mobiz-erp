@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')




<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit PickList</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
<div class="row">
                        
                        <div class="col-md-4">
                          <div class="form-group row">
                            <label class="col-sm-4 col-form-label"> {{$picklist->invoice_no}}</label>
                          </div>
                        </div>
        
                        <div class="col-md-4">
                          <div class="form-group row">
                        
                           
                            <label class="col-sm-4 col-form-label"> @foreach($picklist->driver as $drive) {{$drive->name}}  @endforeach</label>
                            
                            <label class="col-sm-4 col-form-label"> SO: {{ $salesOrder->invoice_no ?? '' }}  </label>
                            <label class="col-sm-4 col-form-label"> Customer: {{$customer->name ?? ''}}  </label>

                          </div>
                        </div>
</div>

           
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr>
                          <th>NO</th>
                          
                          <th>Product</th>
                           <th>Unit</th>
                          <th>Qty</th>
                          
                        </tr>
                      </thead>
                      <tbody>
                      @if($picklist)
                        @foreach($picklist->detail as $key=>$van)
                        <tr id="{{$van->id}}">
                        <td>{{1+$key}}</td>
                       
                            <td class="name"> <select class="form-control select2" name="product_id[]">
                                                            <option value="0">Select Product</option>
                                                            @foreach($products as $product)
                                                                <option value="{{ $product->id }}"  {{ $van->item_id == $product->id ? 'selected' : '' }}>
                                                                    {{ $product->name }}</option>
                                                            @endforeach
                                                        </select></td>
                              <td class="name"> {{$van->unit}} </td>
                            <td class="name"> {{$van->quantity}} </td>
                           
                            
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
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
@endsection


     

