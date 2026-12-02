
                       
@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Fixed assets</h1><p>Assets, depreciation and disposal</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('assets.create') }}"><i class="mdi mdi-plus"></i> New asset</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     

 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                                <th>No</th>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Original Value</th>
                                <th>Life Cycle</th>
                                <th>Residual Value</th>
                                <th>Acquisition Date</th>
                                <th>Method</th>
                                <th>Posting</th>
                                <th>Duration</th>
                                <!-- <th>Accumulated Account</th>
                                <th>Expense Account</th> -->
                                <th>Status</th>
                                <th>Action</th>
                                
                        </tr>
                      </thead>
                      
                      
                      <tbody>
                      @foreach($assets as $index => $asset)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $asset->code }}</td>
                                    <td>{{ $asset->name }} | {{ $asset->description }}</td>
                                    <td>{{ $asset->original_value }}</td>
                                    <td>{{ $asset->life_cycle_value }} {{ $asset->life_cycle_type }}</td>
                                    <td>{{ $asset->residual_value }}</td>
                                    <td>{{ $asset->acquisition_date }}</td>
                                    <td>{{ $asset->depreciation_method	 }}</td>
                                    <td>{{ $asset->posting_period }}</td>
                                    <td>{{ $asset->duration }}</td>
                                    <!-- <td>{{ $asset->accumulatedAccount->name ?? '-' }}</td>
                                    <td>{{ $asset->expenseAccount->name ?? '-' }}</td> -->
                                     <td>
                                   @if($asset->status == 0)
    <label class="btn btn-danger btn-sm">Cancel</label>
@elseif($asset->status == 1)
    <label class="btn btn-warning btn-sm">Draft</label>
@elseif($asset->status == 2)
    <label class="btn btn-success btn-sm">Confirm</label>
@elseif($asset->status == 3)
    <label class="btn btn-info btn-sm">Disposed</label>
@else
    <label class="btn btn-secondary btn-sm">Unknown</label>
@endif</td>
                                    
                                      <td>  @if($asset->status == 1)
            <a class="btn btn-warning btn-sm" href="{{ route('asset-master.edit', $asset->id) }}">
                <i class="fas fa-edit"></i> Edit
            </a>
            <a href="{{ route('assets.confirm', $asset->id) }}" class="btn btn-sm btn-success">Confirm</a>

        @endif
                                     <a href="{{ route('assets.view', $asset->id) }}" class="btn btn-info btn-sm" title="View">
            <i class="mdi mdi-eye"></i>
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
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
@endsection
