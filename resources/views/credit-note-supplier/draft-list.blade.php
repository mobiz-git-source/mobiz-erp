@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
.table-responsive {
    width: 100%;
    overflow-x: auto;
}

td {
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Supplier Credit List</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
            <h4>Supplier Credit List
               
            </h4>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif


@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
   <div class="table-responsive" style="overflow-x:auto;">
    <table class="table table-bordered table-striped table-hover" id="value-table">
                <thead>
                    <tr>
                        <th>Date</th>
                         <th>Reference</th>
                        <th>Supplier</th>
                        <th>Type</th>
                        <th>Narration</th>
                        <th class="text-right">Amount</th>
                        <th class="text-right">VAT</th>
                        <th class="text-right">Total</th>
                        <th>Status</th>
                        
                    </tr>
                </thead>
                <tbody>
                  @php use Illuminate\Support\Str; @endphp
                    @foreach($discounts as $row)
                    <tr>
                        <td>{{ sys_date($row->in_date) }}</td>
                        <td>{{ $row->invoice_no }}</td>
                        <td>{{ $row->supplier->name ?? '' }}</td>
                        <td>{{ $row->accountHead->name ?? '' }}</td>
                       <td title="{{ $row->narration }}">
    {{ Str::limit($row->narration, 30) }}
</td>
                        <td class="text-right">{{ number_format($row->amount, $currencyDecimals ??2) }}</td>
                        <td class="text-right">{{ number_format($row->vat, $currencyDecimals ??2) }}</td>
                        <td class="text-right">{{ number_format($row->amount + $row->vat,$currencyDecimals ?? 2) }}</td>
                       

                       <td> 
                      <a href="{{ route('credit-note-supplier.edit', $row->id) }}" class="btn btn-success btn-sm">Confirm</a>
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
function showCancelPopup(id, actionType) {
    const baseUrl = "{{ url('/') }}";
    const actionUrl = `${baseUrl}/credit-note-supplier/${id}/destroy-with-reason`; // You can customize this route

    document.getElementById('cancelForm').action = actionUrl;
    document.getElementById('invoice_id').value = id;
    document.getElementById('action_type').value = actionType;

    $('#cancelModal').modal('show');
}
</script>
<script>
$(document).ready( function () {
    $('#value-table').DataTable();
});
</script>
@endsection
