@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Day Close Reversal</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                     

@if($message = Session::get('success'))
<div class="alert alert-success">
  <p>{{$message}}</p>
</div>
@endif

@if($message = Session::get('error'))
<div class="alert alert-danger">
  <p>{{$message}}</p>
</div>
@endif

                  <p class="card-description">
                    Only the most recent approved day close for each user is shown here and can be reversed.
                    Reversing will change its status to pending approval, so it can be corrected and approved again.
                  </p>

                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>No</th>
                          <th>Invoice No</th>
                          <th>Date</th>
                          <th>Salesman</th>
                          <th>Van</th>
                          <th  style="text-align:right;">Balance Cash In Hand</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($results))
                        @foreach($results as $key=>$data)
                        <tr id="{{$data->id}}">
                            <td>{{1+$key}}</td>
                            <td>{{$data->invoice_no}}</td>
                            <td>{{ sys_date($data->in_date) }}</td>
                            <td class="name">@foreach($data->user as $user) {{$user->name}} @endforeach</td>
                            <td>@foreach($data->van as $van) {{$van->name}} @endforeach</td>
                            <td style="text-align:right;">{{ number_format($data->balance_cash_in_hand, $currencyDecimals) }}</td>
                            <td>
                              <a href="{{ route('day-close-reverse-view', $data->id) }}" class="btn btn-warning btn-sm">
                                <i class="fa fa-undo"></i> Reverse
                              </a>
                            </td>
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="7">Sorry, No Records found!</td></tr>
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
    $('#value-table').DataTable({
        "paging": true,
        "ordering": false
    });
} );
</script>
@endsection
