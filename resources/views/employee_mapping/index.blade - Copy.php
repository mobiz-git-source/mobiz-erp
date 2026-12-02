@extends('layouts.layout')
@section('content')

<div class="main-panel">
    <div class="content-wrapper">
  <div class="col-lg-12 grid-margin stretch-card">
              <div class="card">
                <div class="card-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             <h4 class="card-title">Linked Employees</h4>
                      
                    </div>
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12  heading" style="text-align:end;">
                    <a href="{{ route('employee-mapping.create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
                    </div>
                       
                   
                </div>
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                  <table class="table table-bordered">
        <thead>
            <tr>
                <th>Employee</th>
                <th>Machine</th>
                <th>Machine Employee ID</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($mappings as $map)
                <tr>
                    <td>{{ $map->employee->name ?? '' }}</td>
                    <td>{{ $map->machine->name ?? '' }}</td>
                    <td>{{ $map->machine_employee_id }}</td>
                    <td>
                        <form action="{{ route('employee-mapping.destroy', $map->id) }}" method="POST" onsubmit="return confirm('Delete this link?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger">Remove</button>
                        </form>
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
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
@endsection
