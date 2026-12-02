@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Material Expense Details</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
      <div>
        <div class="skin-body">
                        <div class="row">
                            <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                                
                            </div>
                            <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                                <a href="{{ route('material-expenses.index') }}" class="btn btn-secondary btn-sm">
                                    <i class="mdi mdi-arrow-left"></i> Back to List
                                </a>
                               
                            </div>
                        </div>
                        
                        <div class="row">
                            <!-- Header Information -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-info text-white">
                                        <h5 class="mb-0">Expense Information</h5>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-borderless">
                                            <tr>
                                                <th width="40%">Date:</th>
                                                <td>{{ \Carbon\Carbon::parse($materialExpense->date)->format('d/m/Y') }}</td>
                                            </tr>
                                           
                                            <tr>
                                                <th>Status:</th>
                                               <td>
    @if($materialExpense->status == 2)
        <span class="badge badge-success">Confirmed</span>
    @elseif($materialExpense->status == 0)
        <span class="badge badge-danger">Cancelled</span>
    @else
        <span class="badge badge-warning">Draft</span>
    @endif
</td>
                                            </tr>
                                             <tr>
                                                <th>warehouse:</th>
                                                <td class="font-weight-bold text-primary">{{ $materialExpense->warehouse->name, 2 }}</td>
                                            </tr>
                                            <tr>
                                                <th>Total Amount:</th>
                                                <td class="font-weight-bold text-primary">{{ number_format($materialExpense->total_amount, $currencyDecimals ??2) }}</td>
                                            </tr>
                                          
                                        </table>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Narration -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-info text-white">
                                        <h5 class="mb-0">Narration</h5>
                                    </div>
                                    <div class="card-body">
                                        <p>{{ $materialExpense->narration ?? 'No narration provided' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Expense Details -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header bg-info text-white">
                                        <h5 class="mb-0">Expense Details</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-bordered">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Product</th>
                                                        <th>Unit</th>
                                                        <th>Quantity</th>
                                                        <th>Rate</th>
                                                        <th>Amount</th>
                                                        <th>Expense GL Account</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($materialExpense->details as $index => $detail)
                                                    <tr>
                                                        <td>{{ $index + 1 }}</td>
                                                        <td>{{ $detail->product->name ?? 'N/A' }}</td>
                                                        <td>{{ $detail->unit->name ?? 'N/A' }}</td>
                                                        <td class="text-right">{{ number_format($detail->quantity, 3) }}</td>
                                                        <td class="text-right">{{ number_format($detail->rate,$currencyDecimals ?? 2) }}</td>
                                                        <td class="text-right font-weight-bold">{{ number_format($detail->amount,$currencyDecimals ?? 2) }}</td>
                                                        <td>{{ $detail->expenseGl->name ?? 'N/A' }} ({{ $detail->expenseGl->Code ?? '' }})</td>
                                                    </tr>
                                                    @endforeach
                                                    <tr class="table-active">
                                                        <td colspan="5" class="text-right font-weight-bold">Total:</td>
                                                        <td class="text-right font-weight-bold text-primary">{{ number_format($materialExpense->total_amount,$currencyDecimals ?? 2) }}</td>
                                                        <td></td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="row mt-4">
                            <div class="col-12 text-center">
                                @if($materialExpense->status == '1')
                                    <form action="{{ route('material-expenses.confirm', $materialExpense->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-success mr-2" onclick="return confirm('Confirm this expense?')">
                                            <i class="mdi mdi-check"></i> Confirm Expense
                                        </button>
                                    </form>
                                    
                                    <form action="{{ route('material-expenses.destroy', $materialExpense->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this expense?')">
                                            <i class="mdi mdi-delete"></i> Delete
                                        </button>
                                    </form>
                                @elseif($materialExpense->status == '2')
                                   
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection