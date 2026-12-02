@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Asset types</h1><p>Fixed-asset categories with their GL accounts</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('asset-type.create') }}"><i class="mdi mdi-plus"></i> New asset type</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>No</th>
                          <th>Name</th>
                          <th>Asset Gl</th>
                          <th>Expense GL</th>
                          <th>Revenue GL</th>
                          <th>Liability GL(Deferred Revenue)</th>
                          <th>Asset Type</th>
                         
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($assetTypes))
                        @foreach($assetTypes as $key=>$service)
                        <tr id="{{$service->id}}">
                            <td>{{1+$key}}</td>
                             <td class="name">{{$service->name}}</td>
                             <td> {{ optional($service->accounts)->name ?? 'N/A' }} </td>
                             <td>{{ optional($service->accrual)->name ?? 'N/A' }} </td>
                              <td>{{ optional($service->revenue)->name ?? 'N/A' }} </td>
                               
                            
                             <td>{{ optional($service->liability)->name ?? 'N/A' }} </td>
                             <td class="name">{{$service->asset_type ?? ''}}</td>
                              <td><a class="btn btn-minier btn-warning btn-edit" href="{{ route('asset-type.edit',$service->id) }}"><i class="fa fa-edit"></i> </a>
                                               <button type="button" class="btn btn-minier btn-info" data-toggle="modal" data-target="#salesPostingModal">
        <i class="fa fa-info-circle"></i>
    </button>   </td>  
                      
                            </td>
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
            <!-- Sales Posting Info Modal -->
<div class="modal fade" id="salesPostingModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Sales Posting Information</h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <div class="modal-body">

                <h5><strong>1. When Deferred Revenue (Liability) is Configured:</strong></h5>

                <p><strong>Invoice Entry:</strong></p>
                <ul>
                    <li>Dr Accounts Receivable</li>
                    <li>Cr Deferred Revenue (Liability GL)</li>
                    <li>Cr VAT Payable</li>
                </ul>

                <p><strong>Monthly Revenue Recognition:</strong></p>
                <ul>
                    <li>Dr Deferred Revenue</li>
                    <li>Cr Revenue GL</li>
                </ul>

                <hr>

                <h5><strong>2. When Deferred Revenue is Not Configured:</strong></h5>

                <p><strong>Invoice Entry:</strong></p>
                <ul>
                    <li>Dr Accounts Receivable</li>
                    <li>Cr Revenue GL</li>
                    <li>Cr VAT Payable</li>
                </ul>

            </div>
        </div>
    </div>
</div>
            </div>
            
@endsection
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
@section('script')
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
@endsection
