@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')




<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Collection Detail</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
@if(!empty($cancelInfo))
{{-- (2026-11-23) cancelled receipt: the lines below are what it had allocated before the cancel --}}
<div class="mz-alert err" style="margin-bottom:12px">
  <b>This receipt is cancelled.</b>
  @if($cancelInfo['reversal_no']) Reversal {{ $cancelInfo['reversal_no'] }}@endif
  @if($cancelInfo['date']) on {{ sys_date($cancelInfo['date']) }}@endif
  @if($cancelInfo['by']) by {{ $cancelInfo['by'] }}@endif.
  @if($cancelInfo['reason'])<br>Reason: {{ $cancelInfo['reason'] }}@endif
  <br><span style="font-weight:400">The invoices below are what it had settled before it was cancelled. The cancel released them: they are open again or settled by another receipt.</span>
</div>
@endif
<div class="card">
    <div class="card-body">
        <div class="info-card-row">
            <div class="info-card">
                <div class="info-card-label">Invoice No</div>
                <div class="info-card-value">{{ $report_view->invoice_no }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Date</div>
                <div class="info-card-value">{{ $report_view->in_date ? sys_date($report_view->in_date) : 'N/A' }}</div>
            </div>
            @if($report_view->van && count($report_view->van) > 0)
            <div class="info-card">
                <div class="info-card-label">Van</div>
                <div class="info-card-value">
                    @foreach($report_view->van as $van_detail)
                        {{ $van_detail->name }}
                    @endforeach
                </div>
            </div>
            @endif
            <div class="info-card">
                <div class="info-card-label">User</div>
                <div class="info-card-value">
                    @foreach($report_view->user as $user)
                        {{ $user->name }}
                    @endforeach
                </div>
            </div>
            @if(($report_view->payment_type ?? null) === 'Individual')
            <div class="info-card">
                <div class="info-card-label">Customer</div>
                <div class="info-card-value">
                    @foreach($report_view->customer as $customer)
                        {{ $customer->name }}
                    @endforeach
                </div>
            </div>
            @else
            <div class="info-card">
                <div class="info-card-label">Customer Group</div>
                <div class="info-card-value">
                    @if($report_view->customergroup instanceof \Illuminate\Support\Collection)
                        @foreach($report_view->customergroup as $customergroup)
                            {{ $customergroup->name }}
                        @endforeach
                    @else
                        {{ optional($report_view->customergroup)->name }}
                    @endif
                </div>
            </div>
            @endif
            <div class="info-card">
                <div class="info-card-label">Collection Type</div>
                <div class="info-card-value">{{ $report_view->collection_type ?? 'N/A' }}</div>
            </div>
            @if(!empty($report_view->cheque_no))
            <div class="info-card">
                <div class="info-card-label">Cheque No</div>
                <div class="info-card-value">{{ $report_view->cheque_no }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Cheque Date</div>
                <div class="info-card-value">{{ $report_view->cheque_date ? sys_date($report_view->cheque_date) : 'N/A' }}</div>
            </div>
            @if($report_view->collection_type === 'Cheque' && ($report_view->bank_reference ?? null))
            <div class="info-card">
                <div class="info-card-label">Customer's bank</div>
                <div class="info-card-value">{{ $report_view->bank_reference }}</div>
            </div>
            @endif
            @endif
            {{-- (2026-11-28) our bank account the cheque / transfer went into --}}
            @if(in_array($report_view->collection_type, ['Cheque', 'Transfer'], true) && $report_view->bank)
            <div class="info-card">
                <div class="info-card-label">{{ $report_view->collection_type === 'Cheque' ? 'Registered to (our bank)' : 'Received in' }}</div>
                <div class="info-card-value">{{ is_numeric($report_view->bank) ? (optional(\App\Models\BankMaster::find($report_view->bank))->bank_name ?? $report_view->bank) : $report_view->bank }}</div>
            </div>
            @endif
            <div class="info-card">
                <div class="info-card-label">Net Amount</div>
                <div class="info-card-value">{{ number_format(($report_view->amount ?? 0) - ($chequeCollectionMaster->round_off ?? 0),$currencyDecimals?? 2) }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Round Off</div>
                <div class="info-card-value">{{ number_format($chequeCollectionMaster->round_off ?? 0,$currencyDecimals?? 2) }}</div>
            </div>
            @if(($report_view->payment_type ?? null) !== 'Individual' && ($rebate->amount ?? 0) != 0)
            <div class="info-card">
                <div class="info-card-label">Rebate</div>
                <div class="info-card-value">{{ number_format($rebate->amount ?? 0,$currencyDecimals?? 2) }}</div>
            </div>
            @endif
            <div class="info-card">
                <div class="info-card-label">Total Amount</div>
                <div class="info-card-value">{{ number_format($report_view->amount ?? 0,$currencyDecimals?? 2) }}</div>
            </div>
        </div>

        @if($report_view->narration)
        <div class="info-card-row mt-2">
            <div class="info-card info-card-wide">
                <div class="info-card-label">Narration</div>
                <div class="info-card-value">{{ $report_view->narration }}</div>
            </div>
        </div>
        @endif
    </div>
</div>

<style>
.info-card-row {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
}
.info-card {
    flex: 1 1 160px;
    background: #fff;
    border: 1px solid #edf0f5;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    padding: 14px 16px;
}
.info-card-wide {
    flex: 1 1 100%;
}
.info-card-label {
    font-size: 12px;
    color: #9aa1ac;
    margin-bottom: 6px;
}
.info-card-value {
    font-size: 15px;
    font-weight: 600;
    color: #222;
}
</style>

                
             
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr>
                          <th>NO</th>
                          <th>Reference Date</th>
                          <th>Invoice No</th>
                           <th style="text-align:right">{{ !empty($cancelInfo) ? 'Amount (before cancel)' : 'Amount' }}</th>
                       
                        </tr>
                      </thead>
                      <tbody>
                      @if($report_view)
                      @php
                          $totalAmount = 0;
                          $rowNum = 0;
                          $isGroupReceipt = ($report_view->payment_type ?? null) !== 'Individual';
                      @endphp
                        @foreach($groupedDetail as $group)
                        @if($isGroupReceipt)
                        <tr class="customer-group-row">
                            <td colspan="4">{{ $group['customer_name'] }}</td>
                        </tr>
                        @endif
                        @foreach($group['rows'] as $van)
                           @php $totalAmount += $van->amount; $rowNum++; @endphp
                        <tr id="{{$van->id}}">
                        <td>{{ $rowNum }}</td>
                            <td class="name">{{ $van->invoice_date ? sys_date($van->invoice_date) : '' }}</td>
                            <td class="name">{{$van->invoive_no}} </td>
                             <td class="name" style="text-align:right">{{ number_format($van->amount,$currencyDecimals?? 2) }}</td>
                      </tr>
                        @endforeach
                        @if($isGroupReceipt)
                        <tr class="customer-subtotal-row">
                           <td colspan="3" style="text-align:right"><strong>Subtotal</strong></td>
                             <td style="text-align:right"><strong>{{ number_format($group['subtotal'],$currencyDecimals?? 2) }}</strong></td>
                        </tr>
                        @endif
                        @endforeach
          
                        <tr>
                        <td>#</td>
                           <td></td>
                           <td  style="text-align:right"><strong>Total</strong></td>
                             <td style="text-align:right"><strong>{{ number_format($totalAmount, $currencyDecimals?? 2) }}</strong></td>
                        </tr>
                        @else
                        <tr><td colspan="4">Sorry, No Records found!</td></tr>
                        @endif
                      </tbody>
                    </table>
                  </div>

<style>
.customer-group-row td {
    background: #eef0f5;
    font-weight: 700;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #444;
}
.customer-subtotal-row td {
    background: #fbfbfc;
    border-top: 1px dashed #ccc;
}
</style>
                    
                    
                    
        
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


     

