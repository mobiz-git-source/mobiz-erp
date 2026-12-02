@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Shift Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          <!-- Page Title -->
          <div class="row">
            <div class="col-md-12">
              
            </div>
            <!-- Filter Form -->
            <div class="col-md-12 text-right">
              <form class="form-sample" action="{{ url('shift-report') }}" method="get">
                {{ csrf_field() }}
                <div class="form-row row mz-filters">
                  <div class="col-md-3">
                    <label>From Date</label>
<input type="date" name="from_date" class="form-control" value="{{ request('from_date', date('Y-m-d')) }}">
                  </div>
                  <div class="col-md-3">
                    <label>To Date</label>
<input type="date" name="to_date" class="form-control" value="{{ request('to_date', date('Y-m-d')) }}">
                  </div>
                  <!-- <div class="col-auto">
                    <label>Shift</label>
<select class="form-control" name="shift_id" id="shift_id">
                      <option value="0">Select Shift</option>
                      @foreach($shift as $shif)
                        <option value="{{ $shif->id }}" {{ request('shift_id') == $shif->id ? 'selected' : '' }}>
                          {{ $shif->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-auto">
                    <label>Location</label>
<select name="location" id="location" class="form-control">
                      <option value="">-- Select Location --</option>
                      @foreach($warehouse as $location)
                        <option value="{{ $location->id }}" {{ request('location') == $location->id ? 'selected' : '' }}>
                          {{ $location->name }}
                        </option>
                      @endforeach
                    </select>
                  </div> -->
                  <div class="col-auto">
                    <button type="submit" class="btn btn-primary mb-2">Filter</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
<br>
          <!-- Success/Error Message -->
          @if($message = Session::get('success'))
            <div class="alert alert-success">
              <p>{{ $message }}</p>
            </div>
          @endif
          @if($error = Session::get('error'))
            <div class="alert alert-danger">
              <p>{{ $error }}</p>
            </div>
          @endif

          <!-- Table Section -->
          <div class="table-responsive">
            <table class="table table-hover" id="value-table">
              <thead>
                <tr>
                  <th>Reference</th>
                  <th>Date</th>
                  <th>Shift</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @if(count($groupedProductions))
                  @foreach($groupedProductions as $group)
                    <tr>
                      <td>{{ $group->reference }}</td>
                      <td>{{ date('d-m-Y', strtotime($group->date)) }}</td>
                      <td>{{ $group->shift }}</td>
                      <td>
                        <a href="{{ url('shift-report/details') }}?reference={{ $group->reference }}&date={{ $group->date }}&shift={{ $group->shift }}&location={{ request('location') }}" 
                           class="btn btn-primary btn-sm" target="_blank">
                          <i class="fa fa-file-text-o"></i> Report
                        </a>
                      </td>
                    </tr>
                  @endforeach
                @else
                  <tr><td colspan="4" class="text-center">Sorry, no records found!</td></tr>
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