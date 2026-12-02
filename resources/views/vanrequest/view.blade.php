@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')




<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Van stock request</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
{{-- (2026-11-18) cancel the van request; a loaded one gives the goods back to the warehouse (VanLoad::cancel) --}}
@php $vrSt = (int) ($vanrequst->status ?? -1); @endphp
@if(session('error'))<div class="alert alert-danger" style="margin:8px 0">{{ session('error') }}</div>@endif
@if(in_array($vrSt, [1, 2, 3], true))
<form method="POST" action="{{ route('vanrequest.cancel', $vanrequst->id) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:8px 0 12px;padding:10px 12px;border:1px solid #fecaca;background:#fef2f2;border-radius:10px"
      onsubmit="return confirm('Cancel van request {{ $vanrequst->invoice_no }}?{{ $vrSt === 3 ? ' The loaded goods go out of the van and back into the warehouse.' : '' }}')">
  @csrf
  <span style="font-size:.84rem;color:#991b1b;font-weight:700">Cancel this request</span>
  <span style="font-size:.78rem;color:#6b7280">{{ $vrSt === 3 ? 'Loaded: the goods go back from the van to the warehouse (only if the van still holds them all).' : 'Nothing has moved yet.' }}</span>
  <input type="text" name="cancel_reason" class="form-control" required maxlength="255" placeholder="Reason" style="flex:1;min-width:200px;height:32px">
  <button type="submit" class="btn btn-sm btn-outline-danger">Cancel request</button>
</form>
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
                          <th>Approved Qty</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if($vanrequst)
                        @foreach($vanrequst->detail as $key=>$van)
                        <tr id="{{$van->id}}">
                        <td>{{1+$key}}</td>
                            <td class="name">{{$van->product_name}} </td>
                              <td class="name"> {{$van->unit}} </td>
                            <td class="name"> {{$van->quantity}} </td>
                            <td class="name"> {{$van->approved_quantity}} </td>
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


     

