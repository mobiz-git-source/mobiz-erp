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
                        <div class="col-md-6">
                                 <h4 class="card-title">Pick List </h4>
                        </div>
                           <div class="col-md-12 heading text-right">
                        
                        </div>
                        <div class="col-md-6">
                        </div>
                    </div>
          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif


<table class="table table-hover" id="value-table">
      <thead>
        <tr>
        <th>Date</th>
           <th>Invoice No</th>
           <th>Outbound No</th>
       
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
  @foreach($masters as $master)
  <tr>
    <td>{{$master->created_at}}</td>
     <td>{{ $master->invoice_no }}</td>
    <td>{{ $master->outboundMaster->doc_number ?? '-' }}</td>
    <td>
      
         <a href="{{ route('picklist.view', $master->id) }}" class="btn btn-sm btn-info">
          </i> View
        </a>
     
       <a href="{{ route('picklist.create-picking', $master->id) }}" class="btn btn-sm btn-info">
          </i> Create Picking
        </a>
    </td>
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
@section('script')

@endsection