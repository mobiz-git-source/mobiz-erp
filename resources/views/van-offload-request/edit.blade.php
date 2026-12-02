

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
      <div class="mz-hero"><div><h1>Van offload request</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-success">
  <p>{{$message}}</p>
</div>
@endif
@if($message = Session::get('error'))
<div class="alert alert-danger">
  <p>{{$message}}</p>
</div>
@endif   @if ($errors->any())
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
<div class="row">
                        
                        <div class="col-md-4">
                          <div class="form-group row">
                            <label class="col-sm-4 col-form-label"> {{$vanrequst->invoice_no}}</label>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group row">
              
                            <label class="col-sm-4 col-form-label"> @foreach($vanrequst->van as $van_detail) {{$van_detail->name}}  @endforeach</label>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group row">
                        
                           
                            <label class="col-sm-4 col-form-label"> @foreach($vanrequst->user as $user) {{$user->name}}  @endforeach</label>
                          
                            
                          </div>
                        </div>
</div>
<form class="form-sample"  action="{{ route('van-offload-request.update') }}" method="post" enctype="multipart/form-data" id="offloadApproveForm" >
                          {{csrf_field()}}
                   <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                 <input type="hidden" name="vanrequst_id" value="{{$vanrequst->id}}">
                  {{-- (2026-11-18) inventory in the ERP: the offloaded goods go back to these warehouses --}}
                  @if(!empty($whOn))
                  <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;margin:6px 0 12px;padding:12px 14px;background:#f5f6ff;border:1px solid #e0e7ff;border-radius:10px">
                    <div style="min-width:240px">
                      <label class="required" style="display:block;font-size:.72rem;font-weight:800;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;margin-bottom:5px">Return to warehouse</label>
                      <select name="warehouse_id" class="form-control" required>
                        @foreach($whNormal as $w)<option value="{{ $w->id }}" {{ (int) $w->id === (int) $whDefault ? 'selected' : '' }}>{{ $w->name }}{{ $w->is_default === 'Yes' ? ' (default)' : '' }}</option>@endforeach
                      </select>
                    </div>
                    <div style="min-width:240px">
                      <label style="display:block;font-size:.72rem;font-weight:800;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;margin-bottom:5px">Damaged goods to</label>
                      @if($whDamage->count())
                        <select name="damage_warehouse_id" class="form-control">
                          @foreach($whDamage as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
                        </select>
                      @else
                        <div style="font-size:.8rem;color:#b45309;padding-top:6px">No Damage warehouse yet: lines with a "not added to stock" return type cannot be approved.</div>
                      @endif
                    </div>
                    <div style="font-size:.8rem;color:#4b5563;max-width:420px">Return types that add to stock go to the first warehouse; damaged ones (add to stock = No) to the damage warehouse.</div>
                  </div>
                  @endif
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" width="100%">
                      <thead>
                        <tr>
                          <th width="5%">NO</th>
                          <th width="55%">Product</th>
                          <th width="15%">Unit</th>
                          <th width="10%">Qty</th>
                          <th width="15%" >Type</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if($vanrequst)
                        @foreach($vanrequst->detail as $key=>$van)
                        <tr id="{{$van->id}}">
                        <td>{{1+$key}}</td>
                        <input type="hidden" class="form-control"  name="van_stock_detail_id[]" value="{{$van->id}}" />
                            <td class="name">{{$van->product_name}} </td>
                            <td class="name"> {{$van->unit}} </td>
                            <td class="name"> {{$van->quantity}} </td>
                            <!-- <td class="name"> {{$van->product_type}} </td> -->
                            <td class="name">
    <select class="form-control" name="return_type[]">
        <option value="">-- Select Return Type --</option>
        @foreach($returnType as $type)
            <option value="{{ $type->id }}" {{ (int)$type->id === (int)$van->return_type ? 'selected' : '' }}>
                {{ $type->name }}
            </option>
        @endforeach
    </select>
</td>
                            <!-- <td class="name">  <input type="text" class="form-control"  name="approved_qty[]" value="{{$van->quantity}}" width="50%" /></td> -->
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="2">Sorry, No Records found!</td></tr>
                        @endif
                      </tbody>
                    </table>
                  </div>
                  <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit" id="submitBtn">Approve<i class="fas fa-save"></i>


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
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
<script>
    document.getElementById('offloadApproveForm').addEventListener('submit', function () {
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true; // Disable the button
        submitButton.innerHTML = 'Submitting...'; // Optional: Change button text
    });
</script>
@endsection


     

