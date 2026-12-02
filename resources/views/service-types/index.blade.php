@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Expense types</h1><p>Expense items with unit, tax and GL accounts</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('expense-type.create') }}"><i class="mdi mdi-plus"></i> New expense type</a></div></div>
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
                            <th>Unit</th>
                          <th>Expense Gl</th>
                           <th>Expense Type</th>
                           <th>Deduction Code</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($serviceTypes))
                        @foreach($serviceTypes as $key=>$service)
                        <tr id="{{$service->id}}">
                            <td>{{1+$key}}</td>
                             <td class="name">{{$service->name}}</td>
                             <td>
                            {{ optional($service->units)->name ?? 'N/A' }} </td>
                            
                              
                             <td>
                            {{ optional($service->accounts)->name ?? 'N/A' }} </td>
                             <td class="name">{{$service->expense_type ?? ''}}</td>
                                                          <td>{{ optional($service->deduction)->name ?? '' }} </td>

                            
                               <!-- <td>
                            {{ optional($service->revenueaccounts)->name ?? 'N/A' }} </td>
                            <td> -->
                              <!-- <form action="{{ route('service-type.destroy', $service->id) }}" method="post"> -->
                            <td>
                              <a class="btn btn-minier btn-warning btn-edit" href="{{ route('expense-type.edit',$service->id) }}"><i class="fa fa-edit"></i> </a>
                            <!-- @csrf
                        @method('DELETE')
                            <button type="submit" class="btn btn-danger"><i class="fa fa-trash"></i></button>
                              </form> -->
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
            </div>
            
@endsection
@section('script')
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
@endsection
