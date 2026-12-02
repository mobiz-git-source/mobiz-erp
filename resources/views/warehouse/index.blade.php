@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Warehouse</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('warehouse.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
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
                          <th>Type</th>
                          <th>Location</th>
                          <th>Linked To</th>
                          <th>Storage Type</th>
                             <th>Location Code</th>
                                <th>Printer Ip</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($warehouse))
                        @foreach($warehouse as $key=>$warehous)
                        <tr id="{{$warehous->id}}">
                            <td>{{1+$key}}</td>
                            <td class="name">{{$warehous->name}}</td>
                            <td class="name">{{$warehous->type}}</td>
                            <td class="name">{{$warehous->location}}</td>
                            <td class="name">
                                @if($warehous->type === 'Damage' && $warehous->production_warehouse_id)
                                    Damage of {{ $warehouseNames[$warehous->production_warehouse_id] ?? '#' . $warehous->production_warehouse_id }}
                                @elseif($warehous->location === 'Production' && $warehous->store_warehouse_id)
                                    Store: {{ $warehouseNames[$warehous->store_warehouse_id] ?? '#' . $warehous->store_warehouse_id }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="name">{{$warehous->storage_type}}</td>
                            <td class="name">{{$warehous->location_code}}</td>
                            <td class="name">{{$warehous->printer_ip}}</td>
                            <td><form action="{{ route('warehouse.destroy',$warehous->id) }}" method="post">
                            <a class="btn btn-minier btn-warning btn-edit" href="{{ route('warehouse.edit',$warehous->id) }}"><i class="fa fa-edit"></i> </a>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger"><i class="fa fa-trash"></i></button>
                              </form>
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
