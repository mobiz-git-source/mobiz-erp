@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">
          <div class="wk-head"><h4 class="card-title">ASN Confirm</h4><div class="wk-back">@include('partials.back-link', ['url' => route('asn.index')])</div></div>
          <h3>{{ $asn->asn_no }}</h3>

          <form action="{{ route('asn.job.create') }}" method="POST" id="jobForm">
              @csrf
              <input type="hidden" name="asn_id" value="{{ $asn->id }}">

              {{-- Existing job numbers --}}
              <div id="existingBox">
                  <label>Select Job Number:</label>
                  <select id="job_number_id" name="job_number" class="form-control select2">
                      <option value="">--Select--</option>
                      @foreach($jobNumbers as $jobNumber)
                          <option value="{{ $jobNumber }}">{{ $jobNumber }}</option>
                      @endforeach
                  </select>
                  <br>
                  <button type="button" class="btn btn-info btn-sm" id="newBtn">New</button>
              </div>

              {{-- New job number --}}
              <div id="newBox" style="display:none;">
                  <label>Job Number:</label>
                  <input type="text" id="job_number" class="form-control" value="{{$job_invoice_no}}" readonly>
                  <br>
                  <button type="button" class="btn btn-secondary btn-sm" id="backBtn">Back</button>
              </div>

              <br>
              <button type="submit" class="btn btn-primary">Submit</button>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {
    // Initialize Select2
    $('#job_number_id').select2({
        placeholder: "--Select--",
        allowClear: true,
        width: '100%'
    });

    // Switch to new job number
    $('#newBtn').on('click', function () {
        $('#existingBox').hide();
        $('#job_number_id').removeAttr('name'); // disable dropdown
        $('#newBox').show();
        $('#job_number').attr('name', 'job_number'); // enable text input
    });

    // Back to existing job number
    $('#backBtn').on('click', function () {
        $('#newBox').hide();
        $('#job_number').removeAttr('name'); // disable text input
        $('#existingBox').show();
        $('#job_number_id').attr('name', 'job_number'); // enable dropdown
    });
});
</script>
@endsection
