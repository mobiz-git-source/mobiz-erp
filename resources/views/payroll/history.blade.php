@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Payroll History for: {{ $payroll->name }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card skin-body">
        

        <div class="table-responsive mt-4">
          <table class="table table-bordered" id="history-table">
            <thead>
              <tr>
                <th>No</th>
                <th>Type</th>
                <th>Component ID</th>
                <th>Amount</th>
               
               
              </tr>
            </thead>
            <tbody>
              @foreach ($histories as $index => $history)
                <tr>
                  <td>{{ $index + 1 }}</td>
                  <td>{{ $history->type }}</td>
                  <td>{{ $history->allowanceMaster->name  }}</td>
                  <td>{{ $history->amount }}</td>
                 
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <a href="{{ route('payroll.index') }}" class="btn btn-secondary mt-3">Back </a>
      </div>
    </div>
  </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function () {
        $('#history-table').DataTable();
    });
</script>
@endsection
