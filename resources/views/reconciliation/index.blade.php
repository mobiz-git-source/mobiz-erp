{{-- resources/views/reconciliation/index.blade.php --}}
@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Bank reconciliation</h1><p>Statement upload, matching and completion</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('reconciliation.create') }}"><i class="mdi mdi-plus"></i> New reconciliation</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    <div class="col-12 text-right">
                        
                    </div>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="table-responsive">
                        <table class="table" id="value-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Bank Account</th>
                                    <th>Period</th>
                                    <th>Opening Balance</th>
                                    <th>Closing Balance</th>
                                    <th>Status</th>
                                    <th>Progress</th>
                                    <th>Completed By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sessions as $key => $session)
                                <tr>
                                   <td>{{ $key + 1 }}</td>
                                    <td>
                                        {{ $session->bankAccount->name ?? 'N/A' }}<br>
                                    </td>
                                    <td>
                                        {{ sys_date($session['from_date']) }} <br>
                                        <small>to</small> <br>
                                     
                                        {{ sys_date($session['to_date']) }}
                                    </td>
                                    <td class="text-right">{{ number_format($session->opening_balance,$currencyDecimals ?? 2) }}</td>
                                    <td class="text-right">{{ number_format($session->closing_balance,$currencyDecimals ?? 2) }}</td>
                                   <td>
    @php
        $statusClass = [
            'draft' => 'secondary',
            'in_progress' => 'info',
            'completed' => 'success',
            'locked' => 'dark'
        ][$session->status] ?? 'secondary';
    @endphp
    <span class="badge badge-{{ $statusClass }}">{{ ucfirst($session->status) }}</span>
</td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar progress-bar-striped" 
                                                 style="width: {{ $session->progress }}%">
                                                {{ $session->progress }}%
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($session->completed_by)
                                            {{ $session->completedBy->name ?? 'N/A' }}<br>
                                            <small>{{ $session->completed_at->format('d-m-Y H:i') }}</small>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        {{-- ── Report button (always visible) ── --}}
                                        <a href="{{ route('reconciliation.reconciliation-report', $session->id) }}"
                                        
                                           class="btn btn-sm btn-warning" title="Reconciliation Report">
                                            <i class="fa fa-file-text"></i>
                                        </a>

                                        @if($session->status == 'draft' || $session->status == 'in_progress')
                                            <a href="{{ route('reconciliation.edit', $session->id) }}" 
                                               class="btn btn-sm btn-info" title="Continue">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            <a href="{{ route('reconciliation.advanced', $session->id) }}" 
                                               class="btn btn-sm btn-primary" title="Advanced Matching">
                                                <i class="fa fa-link"></i>
                                            </a>
                                        @else
                                            <a href="{{ route('reconciliation.show', $session->id) }}" 
                                               class="btn btn-sm btn-success" title="View">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                        @endif
                                        
                                        @if($session->status == 'draft')
                                            <form method="POST" action="{{ route('reconciliation.destroy', $session->id) }}" 
                                                  class="d-inline" 
                                                  onsubmit="return confirm('Delete this reconciliation session?')">
                                                @csrf
                                                @method('DELETE')
                                                  <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                                <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center">No reconciliation sessions found</td>
                                </tr>
                                @endforelse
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