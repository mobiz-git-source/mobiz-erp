@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .dayclose-block {
    border: 1px solid #e9ecef;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  }
  .dayclose-block-header {
    background-color: #f4f5fa;
    font-weight: 600;
    font-size: 1rem;
    border-bottom: 1px solid #e9ecef;
    color: #3e3f5e;
  }
  .dayclose-label {
    display: block;
    font-size: 0.8rem;
    font-weight: 600;
    color: #6c757d;
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
  }
  .dayclose-value {
    padding: 0.5rem 0.75rem;
    background-color: #f7f7fb;
    border: 1px solid #e9ecef;
    border-radius: 4px;
    min-height: 38px;
    font-size: 0.95rem;
  }
  .dayclose-value.amount {
    text-align: right;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Day Close Reversal - {{ $results->invoice_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                        

@if($message = Session::get('error'))
<div class="alert alert-danger">
  <p>{{$message}}</p>
</div>
@endif

                    <div class="row"><br></div>

                    <div class="col-12">

                      <!-- General Details Block -->
                      <div class="card dayclose-block mb-3">
                        <div class="card-header dayclose-block-header">General Details</div>
                        <div class="card-body">
                          <div class="row">
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Date</label>
                              <div class="dayclose-value">{{ sys_date($results->in_date) }}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Van</label>
                              <div class="dayclose-value">@foreach($results->van as $van) {{$van->name}}@endforeach</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Salesman</label>
                              <div class="dayclose-value">@foreach($results->user as $user) {{$user->name}}@endforeach</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Scheduled</label>
                              <div class="dayclose-value">{{$results->scheduled}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Visited</label>
                              <div class="dayclose-value">{{$results->visited}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Not Visited</label>
                              <div class="dayclose-value">{{$results->not_visited}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Visit Pending</label>
                              <div class="dayclose-value">{{$results->visit_pending}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">No of Sale</label>
                              <div class="dayclose-value">{{$results->no_of_sales}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Amount of Sale</label>
                              <div class="dayclose-value amount">{{ number_format($results->amount_of_sales, $currencyDecimals ?? 2) }}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">No of Order</label>
                              <div class="dayclose-value">{{$results->no_of_order}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Amount of Order</label>
                              <div class="dayclose-value amount">{{ number_format($results->amount_of_order, $currencyDecimals ?? 2) }}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">No of Returns</label>
                              <div class="dayclose-value">{{$results->no_of_returns}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Amount of Returns</label>
                              <div class="dayclose-value amount">{{ number_format($results->amount_of_returns, $currencyDecimals ?? 2) }}</div>
                            </div>
                          </div>
                        </div>
                      </div>

                      <!-- Cash Details Block -->
                      <div class="card dayclose-block mb-3">
                        <div class="card-header dayclose-block-header">Cash Details</div>
                        <div class="card-body">
                          <div class="row">
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Opening Cash in Hand</label>
                              <div class="dayclose-value amount">{{ number_format($results->last_day_balance_amount, $currencyDecimals ?? 2) }}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cash Collected</label>
                              <div class="dayclose-value amount">{{ number_format($results->collection_cash_amount, $currencyDecimals ?? 2) }}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Expense</label>
                              <div class="dayclose-value amount">{{ number_format($results->expense, $currencyDecimals ?? 2) }}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cash Deposited</label>
                              <div class="dayclose-value amount">{{ number_format($results->cash_deposited, $currencyDecimals ?? 2) }}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cash Hand Over</label>
                              <div class="dayclose-value amount">{{ number_format($results->cash_hand_over, $currencyDecimals ?? 2) }}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Balance Cash in Hand</label>
                              <div class="dayclose-value amount">{{ number_format($results->balance_cash_in_hand, $currencyDecimals ?? 2) }}</div>
                            </div>
                          </div>
                        </div>
                      </div>

                      <!-- Cheque Details Block -->
                      <div class="card dayclose-block mb-3">
                        <div class="card-header dayclose-block-header">Cheque Details</div>
                        <div class="card-body">
                          <div class="row">
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Collected (No.)</label>
                              <div class="dayclose-value">{{$results->collection_no_of_cheque}}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Collected (Amount)</label>
                              <div class="dayclose-value amount">{{ number_format($results->collection_cheque_amount, $currencyDecimals ?? 2) }}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3"></div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Deposited (No.)</label>
                              <div class="dayclose-value">{{$results->no_of_cheque_deposited}}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Deposited (Amount)</label>
                              <div class="dayclose-value amount">{{ number_format($results->cheque_deposited_amount, $currencyDecimals ?? 2) }}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3"></div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Hand Over (No.)</label>
                              <div class="dayclose-value">{{$results->no_of_cheque_hand_over}}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Hand Over (Amount)</label>
                              <div class="dayclose-value amount">{{ number_format($results->cheque_hand_over_amount, $currencyDecimals ?? 2) }}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3"></div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Balance Cheque in Hand (No.)</label>
                              <div class="dayclose-value">{{$results->no_of_cheque_in_hand}}</div>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Balance Cheque in Hand (Amount)</label>
                              <div class="dayclose-value amount">{{ number_format($results->cheque_amount_in_hand, $currencyDecimals ?? 2) }}</div>
                            </div>
                          </div>
                        </div>
                      </div>

                    </div>

@if($results->documents->count() > 0)
    <div class="row mt-4">
    <div class="col-12">
        <h4 class="card-title">Uploaded Documents</h4>
        <div class="row">
            @foreach($results->documents as $doc)
                <div class="col-md-6 grid-margin stretch-card">
                    <div class="card tale-bg">
                        @php
                            $filePath = public_path('uploads/dayclosedocuments/' . $doc->document_name);
                        @endphp
                        @if(file_exists($filePath))
                            <img src="{{ asset('uploads/dayclosedocuments/' . $doc->document_name) }}"
                                 alt="Day Close Document"
                                 style="width:100%; height:auto; display:block; margin:auto;">
                        @else
                            <img src="{{ asset('images/missing-file.png') }}"
                                 alt="Missing Document"
                                 style="width:100%; height:auto; display:block; margin:auto;">
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

                    <div class="d-flex justify-content-start mt-3">
                      <a href="{{ route('day-close-reverse-list') }}" class="btn btn-light mb-2">
                        <i class="fa fa-arrow-left"></i> Back to List
                      </a>

@if($canReverse)
                      <form action="{{ route('day-close-reverse-submit', $results->id) }}" method="post"
                            class="ml-2"
                            onsubmit="return confirm('Reverse this day close? Its status will change to pending approval, so it can be corrected and approved again.');">
                        @csrf
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <button type="submit" class="btn btn-warning mb-2">
                          <i class="fa fa-undo"></i> Reverse
                        </button>
                      </form>
@else
                      <div class="alert alert-warning mb-2 ml-2 mb-0">
                        This is not the most recent day close for this user, so it cannot be reversed.
                      </div>
@endif
                    </div>

                </div>
              </div>
            </div>
          </div>
            </div>

@endsection
