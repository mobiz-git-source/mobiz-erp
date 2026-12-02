{{-- resources/views/reconciliation/edit.blade.php --}}
@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Bank Reconciliation - Session #{{ $session->id }}</h1></div><div class="mz-right mz-hero-acts"></div></div>
      <div class="skin-plain">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    
                    <div class="float-right">
                        <span class="badge badge-{{ $session->status == 'draft' ? 'warning' : ($session->status == 'in_progress' ? 'info' : 'success') }}">
                            Status: {{ $session->status }}
                        </span>
                    </div>
                </div>
                  @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                <div class="card-body">
                    {{-- Session Info --}}
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <strong>Bank Account:</strong> {{ $session->bankAccount->name ?? 'N/A' }}
                        </div>
                        <div class="col-md-2">
                            <strong>From:</strong> {{ $session->from_date->format('d-m-Y') }}
                        </div>
                        <div class="col-md-2">
                            <strong>To:</strong> {{ $session->to_date->format('d-m-Y') }}
                        </div>
                        <div class="col-md-2">
                            <strong>Opening:</strong> {{ number_format($session->opening_balance,$currencyDecimals ?? 2) }}
                        </div>
                        <div class="col-md-2">
                            <strong>Closing:</strong> {{ number_format($session->closing_balance,$currencyDecimals ?? 2) }}
                        </div>
                    </div>

                    {{-- Upload Form --}}
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-info text-white">
                                    <h5>Upload Bank Statement (CSV)</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" enctype="multipart/form-data" 
                                          action="{{ route('reconciliation.upload', $session->id) }}">
                                        @csrf
                                          <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                        <div class="form-group">
                                            <label>Select CSV File</label>
                                            <input type="file" name="statement" class="form-control-file" 
                                                   accept=".csv,.txt" required>
                                            <small class="form-text text-muted">
                                                Upload the bank statement in CSV format as shown in the example.
                                            </small>
                                        </div>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fa fa-upload"></i> Upload & Process
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-success text-white">
                                    <h5>Progress</h5>
                                </div>
                                <div class="card-body">
                                    <div class="progress mb-3" style="height: 25px;">
                                        <div class="progress-bar progress-bar-striped" 
                                             style="width: {{ $session->progress }}%;">
                                            {{ $session->progress }}%
                                        </div>
                                    </div>
                                    <p>
                                        <strong>Total Lines:</strong> {{ $session->statementLines->count() }}<br>
                                        <strong>Matched:</strong> {{ $session->statementLines->where('match_status', 'matched')->count() }}<br>
                                        <strong>Partial:</strong> {{ $session->statementLines->where('match_status', 'partial')->count() }}<br>
                                        <strong>Unmatched:</strong> {{ $session->statementLines->where('match_status', 'unmatched')->count() }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($session->statementLines->count() > 0)
                        {{-- Statement Lines Table --}}
                        <div class="row">
                            <div class="col-12">
                                <h5>Statement Lines</h5>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Transaction ID</th>
                                                <th>Cheque No.</th>
                                                <th>Description</th>
                                                <th>Withdrawal</th>
                                                <th>Deposit</th>
                                                <th>Matched</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($session->statementLines as $line)
                                            <tr>
                                                <td>{{ $line->txn_date->format('d-m-Y') }}</td>
                                                <td>{{ $line->transaction_id }}</td>
                                                <td>{{ $line->cheque_number }}</td>
                                                <td>{{ Str::limit($line->description, 30) }}</td>
                                                <td class="text-right">{{ $line->withdrawal ? number_format($line->withdrawal,$currencyDecimals ?? 2) : '-' }}</td>
                                                <td class="text-right">{{ $line->deposit ? number_format($line->deposit,$currencyDecimals ?? 2) : '-' }}</td>
                                                <td class="text-right">{{ number_format($line->matched_amount,$currencyDecimals ?? 2) }}</td>
                                                <td>
                                                    <span class="badge badge-{{ 
                                                        $line->match_status == 'matched' ? 'success' : 
                                                        ($line->match_status == 'partial' ? 'warning' : 'danger') 
                                                    }}">
                                                        {{ $line->match_status }}
                                                    </span>
                                                </td>
                                                <td>
                                                    @if($line->match_status != 'matched')
                                                    <a href="{{ route('reconciliation.advanced', $session->id) }}" 
                                                       class="btn btn-sm btn-primary">
                                                        Match
                                                    </a>
                                                    @endif
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="row mt-4">
                            <div class="col-12">
                                <a href="{{ route('reconciliation.advanced', $session->id) }}" 
                                   class="btn btn-primary">
                                    <i class="fa fa-link"></i> Advanced Matching
                                </a>
                                
                                <!-- <form method="POST" action="{{ route('reconciliation.complete', $session->id) }}" 
                                      class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-success" 
                                            onclick="return confirm('Are you sure? This will lock the session.')">
                                        <i class="fa fa-lock"></i> Complete & Lock
                                    </button>
                                </form> -->
                                
                                @if($session->status == 'draft')
                                <form method="POST" action="{{ route('reconciliation.destroy', $session->id) }}" 
                                      class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                      <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                    <button type="submit" class="btn btn-danger" 
                                            onclick="return confirm('Delete this session?')">
                                        <i class="fa fa-trash"></i> Delete
                                    </button>
                                </form>
                                @endif
                            </div>
                        </div>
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