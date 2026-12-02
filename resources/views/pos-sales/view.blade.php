@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>POS Sale</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('pos-sales/list') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif

                  @if($posSales)
                  <div class="table-responsive mb-4">
                    <table class="table table-bordered">
                      <tbody>
                        <tr>
                            <th style="width:16%;">Date</th>
                            <td style="width:34%;">{{ sys_date($posSales->in_date) }} </td>
                            <th style="width:16%;">Invoice No</th>
                            <td style="width:34%;">{{ $posSales->invoice_no }}</td>
                        </tr>
                        <tr>
                            <th>Mode</th>
                            <td>{{ $posSales->cash_card }}</td>
                            <th>Customer</th>
                            <td>{{ $customer->name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Warehouse</th>
                            <td>{{ $warehouse->name ?? '-' }}</td>
                            <th>Receipt No</th>
                            <td>{{ optional($posSales->collection)->voucher_no ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Bank Charge</th>
                            <td>{{ number_format($posSales->bank_charge, $currencyDecimals) }}</td>
                            <th>Paid Amount</th>
                            <td>{{ number_format($posSales->amount_paid, $currencyDecimals) }}</td>
                        </tr>
                        <tr>
                            <th>Total</th>
                            <td>{{ number_format($posSales->total, $currencyDecimals) }}</td>
                            <th>Discount</th>
                            <td>{{ discount_info($posSales, $currencyDecimals)['text'] ?: number_format(0, $currencyDecimals) }}</td>
                        </tr>
                        <tr>
                            <th>VAT / Tax</th>
                            <td>{{ number_format($posSales->total_tax, $currencyDecimals) }}</td>
                            <th>Round Off</th>
                            <td>{{ number_format($posSales->round_off, $currencyDecimals) }}</td>
                        </tr>
                        <tr>
                            <th>Grand Total</th>
                            <td><strong>{{ number_format($posSales->grand_total, $currencyDecimals) }}</strong></td>
                            <th>Status</th>
                            <td>
                                @if($posSales->status==0) <label class="badge badge-danger">Cancelled</label>
                                @elseif($posSales->status==1) <label class="badge badge-warning">Active</label>
                                @else <label class="badge badge-success">Confirm</label>
                                @endif
                            </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  @endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                   
                          <th>Product</th>
                          <th>Unit</th>
                          <th>Quantity</th>
                          <th>Rate</th>
                          <th>Amount</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($posSalesDetail))
                        @foreach($posSalesDetail as $key=>$detail)
                        <tr>
                         
                            <td class="name">@foreach($detail->product as $pro){{$pro->name}} @endforeach</td>
                            <td class="name">@foreach($detail->units as $unit){{$unit->name}} @endforeach</td>
                            <td class="name">{{$detail->quantity}} </td>
                            <td class="name">{{$detail->mrp}} </td>
                            <td class="name">{{$detail->amount}} </td>
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="2">Sorry, No Records found!</td></tr>
                        @endif
                      </tbody>
                    </table>
                  </div>

                  @if(isset($accrualDetails) && count($accrualDetails))
                  <div class="table-responsive mt-4">
                    <h5 class="card-title">Accrual / Deferred Revenue Schedule</h5>
                    <table class="table table-bordered" id="accrual-table">
                      <thead>
                        <tr>
                          <th>Product</th>
                          <th>Month #</th>
                          <th>Recognition Date</th>
                          <th>Amount</th>
                          <th>Reference No</th>
                          <th>Narration</th>
                        </tr>
                      </thead>
                      <tbody>
                        @php $accrualTotal = 0; @endphp
                        @foreach($accrualDetails as $accrual)
                        <tr>
                            <td class="name">{{ $accrual->product_name ?? '-' }}</td>
                            <td class="name">{{ $accrual->month_no }}</td>
                            <td class="name">{{ $accrual->recognition_date }}</td>
                            <td class="name">{{ number_format($accrual->amount, $currencyDecimals) }}</td>
                            <td class="name">{{ $accrual->reference_no ?? '-' }}</td>
                            <td class="name">{{ $accrual->narration }}</td>
                      </tr>
                        @php $accrualTotal += $accrual->amount; @endphp
                        @endforeach
                      </tbody>
                      <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Total Accrual Amount</th>
                            <th>{{ number_format($accrualTotal, $currencyDecimals) }}</th>
                            <th colspan="2"></th>
                        </tr>
                      </tfoot>
                    </table>
                  </div>
                  @endif
                </div>
              </div>
            </div>
            </div>
            </div>

@endsection
@section('script')
<!-- <script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script> -->
<!-- <script>
    $(document).ready(function () {
        var t = $('#value-table').DataTable({
            "columnDefs": [{
                "searchable": false,
                "orderable": false,
                "targets": 0 // target the first column for serial numbers
            }],
            "order": [[1, 'asc']], // order by the second column (Code)
        });

        // Add serial number index in the first column
        t.on('order.dt search.dt', function () {
            t.column(0, { search: 'applied', order: 'applied' }).nodes().each(function (cell, i) {
                cell.innerHTML = i + 1;
            });
        }).draw();
    });
</script> -->
@endsection
