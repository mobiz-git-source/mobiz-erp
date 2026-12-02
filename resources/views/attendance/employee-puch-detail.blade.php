@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Employee Punch Detail</h1>@if(!empty($employeeName))<p>{{ $employeeName }}</p>@endif</div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          {{-- (2026-11-23) one date range at a time (last 31 days by default) --}}
          <form method="GET" class="d-flex flex-wrap align-items-end" style="gap:10px">
            <div><label class="mb-1" style="font-size:.78rem">From</label><input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
            <div><label class="mb-1" style="font-size:.78rem">To</label><input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
            <button type="submit" class="btn btn-primary btn-sm">Show</button>
            <span class="text-muted" style="font-size:.8rem">{{ count($punches) }} punch{{ count($punches) == 1 ? '' : 'es' }}</span>
          </form>

                  <div class="table-responsive">
                
                <table class="table table-bordered mt-3">
    <thead>
        <tr>
            <th>Date</th>
             <th>Person Name</th>
             <th>Machine</th>
        </tr>
    </thead>
    <tbody>
        @foreach($punches as $row)
            <tr>
                <td>{{ $row->punch_time }}</td>
                <td>{{ $row->personName }}</td>
                <td>{{ $row->machine_name }}</td>
            </tr>
        @endforeach
        @if(count($punches) === 0)<tr><td colspan="3" class="text-muted">No punches in this period.</td></tr>@endif
    </tbody>
</table>

      
                  </div>

            </div>
            </div>
            </div>
            
@endsection
@section('script')

@endsection
