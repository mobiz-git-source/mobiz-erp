@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Indirect Labor Allocations</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('indirect-labor-allocations.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                        
                        
                        <div class="col-md-12 text-right">
                            
                        </div>

                        <div class="table-responsive">
                            <table class="table " id="value-table" >
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>From Date</th>
                                        <th>To Date</th>
                                        <!-- <th>Employees Count</th> -->
                                      
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($allocations as $allocation)
                                    <tr>
                                        <td>{{ $allocation->id }}</td>
                                        <td>
                                            {{ date('d-m-Y', strtotime($allocation->from_date)) }} 
                                        </td>
                                        <td>  {{ date('d-m-Y', strtotime($allocation->to_date)) }}</td>
                                        <!-- <td>
                                            {{ $allocation->details->where('is_present', 1)->count() }} / 
                                            {{ $allocation->details->count() }}
                                        </td> -->
                                        <td>
                                            {{-- (2026-11-16) view link removed: there was never a show page --}}
                                            <a href="{{ route('indirect-labor-allocations.custom_edit', $allocation->id) }}" 
                                               class="btn btn-primary btn-sm">
                                                <i class="mdi mdi-pencil"></i>
                                            </a>
                                            <form action="{{ route('indirect-labor-allocations.destroy', $allocation->id) }}" 
                                                  method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                                                <button type="submit" class="btn btn-danger btn-sm" 
                                                        onclick="return confirm('Are you sure?')">
                                                    <i class="mdi mdi-delete"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{ $allocations->links() }}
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
});
</script>
@endsection