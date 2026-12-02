@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')




<style>
/* ✅ Card-style header chips - same design language as the
   Sales Report / View Request pages' summary strip. */
.stat-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
}
.stat-chip {
    flex: 1 1 200px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    border-radius: 0.5rem;
    background: #f8f9fb;
    border-left: 3px solid #007bff;
}
.stat-chip .stat-label {
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #8a90a2;
    white-space: nowrap;
}
.stat-chip .stat-value {
    font-size: 1.05rem;
    font-weight: 700;
    color: #2b2f3a;
    text-align: right;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Table styling */
.table-sm td, .table-sm th {
    padding: 6px 8px !important;
    font-size: 13px;
}
#value-table td,
#value-table th {
    padding: 6px 8px !important;
    font-size: 13px;
    line-height: 1.3;
    vertical-align: middle;
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Return</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    {{-- ✅ Header as cards - Invoice No / Van / User --}}
                    <div class="stat-strip mb-4">
                        <div class="stat-chip">
                            <span class="stat-label">Invoice No</span>
                            <span class="stat-value">{{ $vansale->invoice_no }}</span>
                        </div>
                        <div class="stat-chip">
                            <span class="stat-label">Van</span>
                            <span class="stat-value">
                                @foreach($vansale->van as $van_detail)
                                    {{ $van_detail->name }}
                                @endforeach
                            </span>
                        </div>
                        <div class="stat-chip">
                            <span class="stat-label">User</span>
                            <span class="stat-value">
                                @foreach($vansale->user as $user)
                                    {{ $user->name }}
                                @endforeach
                            </span>
                        </div>
                    </div>

                
             
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr>
                          <th>NO</th>
                           <th>Type</th>
                          <th>Product</th>
                           <th>Unit</th>
                          <th>Qty</th>
                         
                          <th>Rate</th>
                           <th>Total</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if($vansale)
                        @foreach($vansale->detail as $key=>$van)
                        <tr id="{{$van->id}}">
                        <td>{{1+$key}}</td>
                         <td>{{$van->product_type}}</td>
                            <td class="name">{{$van->name}} </td>
                              <td class="name"> {{$van->unit}} </td>
                            <td class="name"> {{$van->quantity}} </td>
                          
                            <td class="name"> {{$van->mrp}} </td>
                              <td class="name"> {{$van->amount}} </td>
                            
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


     

