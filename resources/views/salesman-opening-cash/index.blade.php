@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Salesman opening cash</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('salesman-opening-cash.create') }}"><i class="mdi mdi-plus"></i> New opening cash</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if (session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>User</th>
                                    <th class="text-right">Opening Cash</th>
                                    <th>Status</th>
                                    <th>Used On Day Close</th>
                                    <th>Added On</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($records))
                                    @foreach($records as $key=>$row)
                                        <tr>
                                            <td>{{1+$key}}</td>
                                            <td class="name">{{ $row->user->name ?? 'N/A' }}</td>
                                            <td class="name text-right">{{number_format($row->opening_cash,$currencyDecimals ?? 2)}}</td>
                                            <td>
                                                @if($row->is_used)
                                                    <span class="badge badge-success">Used</span>
                                                @else
                                                    <span class="badge badge-warning">Pending</span>
                                                @endif
                                            </td>
                                            <td class="name">{{ $row->dayClose->invoice_no ?? ($row->day_close_id ?? '-') }}</td>
                                            <td class="name">{{ $row->created_at->format('Y-m-d') }}</td>
                                            <td>
                                                @if(!$row->is_used)
                                                    <form method="POST"
      action="{{ route('salesman-opening-cash.delete', $row->id) }}"
      style="display:inline-block"
      onsubmit="if(!confirm('Delete this opening cash entry?')) return false;
                this.querySelector('button').disabled = true;">
    @csrf
    <input type="hidden" name="idempotency_token"
           value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
</form>
                                                @endif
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
    $(document).ready(function() {
        $('#value-table').DataTable();
    });
</script>
@endsection
