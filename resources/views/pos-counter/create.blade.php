@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>POS counter close</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
           
                  
                        
                    
                    <div class="row">
                    <br>
                   </div>
                
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
          
        </div>
                  <form class="form-sample"  action="{{ url('pos-counter-close.store') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                          <input type="hidden" name="idempotency_token"
           value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div class="row">  
                        
                <div class="table-responsive">
                  
                    <table >
                  <tbody>
                    <tr>
                    
<input type="hidden" class="form-control" name="last_day_balance_amount" id="last_day_balance_amount" value="{{ $results?->last_day_balance_amount ?? 0 }}" readonly>
                      <td>Cash Collected:<input type="text" class="form-control" name="cash_collected" id="cash_collected" value="{{$collectionpending}}" readonly></td>
                    </tr>
                    <tr>
                             <td>Cash Hand Over:<input type="text" class="form-control" name="cash_hand_over" id="cash_hand_over" value="0"></td>
                      <td>Cash Deposited:<input type="text" class="form-control" name="cash_deposited" id="cash_deposited" value="0"></td>
                 
                      <td>Balance Cash in Hand:<input type="text" class="form-control" name="balance_cash_in_hand" id="balance_cash_in_hand" value="0" readonly></td>
                    </tr>
                  </tbody>
                  </table>
              
                  </div>
                        
                      </div>

                
                <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Send to Approval<i class="fas fa-save"></i>
</button>
                    </div>
                    
 
                    
                  </form>
                  
    
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>No</th>
                          <th>Customer</th>
                           <th>Type</th>
                           <th>Amount</th>
                            <th>Reference</th>
                          
                        </tr>
                      </thead>
                      <tbody>
                         @php
                $totalAmount = 0;
            @endphp
                        @if($collection)
        @forelse ($collection as $index => $col)
          @php
                        $totalAmount += $col->total_amount;
                    @endphp
            <tr>
                <td>{{ $index + 1 }}</td>
              <td>@foreach($col->customer as $cust){{ $cust->name ?? 'N/A' }} @endforeach</td>
                <td>{{ $col->collection_type ?? 'N/A' }}</td>
                <td>{{ number_format($col->total_amount, $currencyDecimals) }}</td>
                <td>@foreach($col->sales as $sal){{ $sal->voucher_no ?? 'N/A' }} | {{ $sal->amount ?? '0.00' }}  @endforeach</td>
            </tr>
        @empty
            <tr>
                <td colspan="5">No collections found.</td>
            </tr>
        @endforelse
        @endif
                      </tbody>
                        @if($collection && $collection->count())
            <tfoot>
                <tr>
                    <th colspan="3" class="text-end" style="text-align:right;">Total</th>
                    <th>{{ number_format($totalAmount, $currencyDecimals) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        @endif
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
   const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
    // Function to update the balance_cash_in_hand calculation
    function updateBalance() {
        
        // Get the values from the inputs
        const lastDayBalanceAmount = parseFloat(document.getElementById('last_day_balance_amount').value) || 0;
        const cashCollected = parseFloat(document.getElementById('cash_collected').value) || 0;
        const cashDeposited = parseFloat(document.getElementById('cash_deposited').value) || 0;
        const cashHandOver = parseFloat(document.getElementById('cash_hand_over').value) || 0;
        
        // Calculate the balance_cash_in_hand
     
        const balanceCashInHand = (lastDayBalanceAmount + cashCollected) - ( cashDeposited + cashHandOver);

        // Update the value of the balance_cash_in_hand input
        document.getElementById('balance_cash_in_hand').value = balanceCashInHand.toFixed(currencyDecimals);
    }

    // Event listeners for the input fields
    document.getElementById('cash_deposited').addEventListener('input', updateBalance);
    document.getElementById('cash_hand_over').addEventListener('input', updateBalance);

    // Trigger initial calculation if needed
    updateBalance();
</script>


@endsection