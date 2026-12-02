@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Van Transfer Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                      <form class="form-sample" action="{{ url('van-transfer-report') }}" method="get">
    {{ csrf_field() }}
    <div class="row mz-filters">

        {{-- Transfer No --}}
        <div class="col-md-3 col-sm-6 col-xs-12">
            <label>Transfer No</label>
<input type="text" name="transfer_no" id="transfer_no" class="form-control"
                   placeholder="Transfer No"
                   value="{{ request('transfer_no') }}">
        </div>

        {{-- Van --}}
        <div class="col-md-3 col-sm-6 col-xs-12">
            <label>Van</label>
<select class="form-control" name="van_id" id="van_id">
                <option value="0">Select Van</option>
                @foreach($vans as $van)
                    <option value="{{ $van->id }}" {{ request('van_id') == $van->id ? 'selected' : '' }}>
                        {{ $van->name }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- From Date (optional) --}}
        <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
            <label>From Date</label>
<input type="date" name="from_date" class="form-control"
                   value="{{ request('from_date') }}">
        </div>

        {{-- To Date (optional) --}}
        <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
            <label>To Date</label>
<input type="date" name="to_date" class="form-control"
                   value="{{ request('to_date') }}">
        </div>

        {{-- Submit --}}
        <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
            <div class="submitbutton">
                <button type="submit" class="btn btn-primary mb-2 submit">Get</button>
            </div>
        </div>

    </div>
</form>     
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif

<div class="table-responsive">
                        <table class="table table-hover" id="report-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th> Transfer_No</th>
                                    <th>Date</th>
                                    <th>User</th>
                                    <th>From Van</th>
                                    <th>To Van</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($vanTransfars as $key => $transfer)
                                    <tr>
                                        <td>{{1+$key}}  </td>
                                        <td>{{ $transfer->invoice_no }}</td>
                                        <td>{{sys_date($transfer->in_date) }}</td>

                                      
                                        <td>
                                            @foreach($transfer->user as $user)
                                                {{ $user->name }} 
                                            @endforeach
                                        </td>
                                        <td>
                                        @foreach($transfer->fromvan as $van)
                                                {{ $van->name }} 
                                            @endforeach

                                        </td>

                                         <td>
                                         @foreach($transfer->tovan as $van)
                                                {{ $van->name }} 
                                            @endforeach
                                       </td>

                                        <td>
                                            @if($transfer->status == 1)
                                                <label class="badge badge-warning">Pending</label>
                                            @elseif($transfer->status == 2)
                                                <label class="badge badge-info">Approved</label>
                                                @elseif($transfer->status == 0)
                                                <label class="badge badge-danger">Canceld</label>
                                                @else
                                                <label class="badge badge-success">Confirm</label>
                                                @endif
                                        </td>
                                        <td>  <a class="btn btn-small btn-outline-secondary btn-icon-text" href="{{ route('vantransfar.view', ['id' => $transfer->id]) }}">
                                                 View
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
    $(document).ready(function () {
        $('#report-table').DataTable({
            order: [[0, 'desc']],
        });
    });
</script>
@endsection





 
                 
                  