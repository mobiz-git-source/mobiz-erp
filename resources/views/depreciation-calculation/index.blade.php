 @extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Depreciation runs</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('depreciation-create') }}"><i class="mdi mdi-plus"></i> New run</a></div></div>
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
                        <th>#</th>
               <th>Reference</th>
              <th>Month</th>
              <th>Year</th>
             
              <th>Net Total</th>
              <th>Status</th>
            
              <th>Action</th>
                          
                        </tr>
                      </thead>
                      <tbody>
                     
                      @foreach ($calculations as $index => $calc)
              <tr>
                <td>{{ $index + 1 }}</td>
                  <td>{{ $calc->invoice_no }}</td>
                <td>{{ $calc->month }}</td>
                <td>{{ $calc->year }}</td>
                 
                <td>{{ number_format($calc->net_total, $currencyDecimals) }}</td>
                <td>
                   @if($calc->status==0) <label class="btn btn-danger">Cancel</label>@elseif($calc->status==1) <lable class="btn btn-warning">Draft</label> @else<lable class="btn btn-success">Posted</label> @endif</td>
                
                        <td>
                  <a href="{{ route('depreciation-calculation.view', $calc->id) }}" class="btn btn-info btn-sm">View</a>
                

                   @if($calc->status==1)
                   <a href="{{ route('depreciation-calculation.confirm', $calc->id) }}" class="btn btn-info btn-sm">Confirm</a>
                   @endif
                     
                     @if($calc->status ==1)
                  <form action="{{ route('depreciation-calculation.destroy', $calc->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to delete this Depreciation?');">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
</form>
 @endif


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


