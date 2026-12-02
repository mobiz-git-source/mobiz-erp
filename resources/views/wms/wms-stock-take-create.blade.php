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
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error']])
<div class="col-12 grid-margin createtable">
              <div class="card">
                <div class="card-body">
           
                  
                        <div class="row">
                        <div class="col-md-12">
                                 <div class="wk-head"><h4 class="card-title">New Stock Take</h4><div class="wk-back">@include('partials.back-link', ['url' => route('wms-stock-take.index')])</div></div>
                        </div>
                           <div class="col-md-6 heading">
                             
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
                  <form class="form-sample"  action="{{ url('wms-stock-take-store') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                              <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                    <div class="row">
                        
                    <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Warehouse</label>
        <div class="col-sm-9">
            <select class="form-control" name="warehouse_id" required>
                <option value="">Select Warehouse</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                        {{ $warehouse->name ?? 'Warehouse ' . $warehouse->id }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

                  
     

                      </div>

                
                <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Submit<i class="fas fa-save"></i>


</button>
                    </div>
                    
                    
                    
                  </form>
                </div>
              </div>
            </div>
          </div>
            </div>
               
@endsection
@section('script')

@endsection