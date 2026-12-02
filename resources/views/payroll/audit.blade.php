@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .audit-wrap { font-family: 'Nunito', system-ui, -apple-system, sans-serif; }
    .audit-row {
        display: flex; align-items: center; gap: 1rem; padding: .75rem 1.1rem;
        border-bottom: 1px solid #e7e5f0;
    }
    .audit-row:last-child { border-bottom: none; }
    .audit-field-chip {
        font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em;
        background: #f0eefb; color: #4f46c7; padding: .15rem .5rem; border-radius: 5px; flex-shrink: 0;
    }
    .audit-values { flex: 1 1 auto; font-size: .875rem; }
    .audit-meta { flex-shrink: 0; text-align: right; font-size: .78rem; color: #7c7a92; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Audit Trail — {{ $payroll->name }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body audit-wrap">

                    <div class="row mb-3">
                        <div class="col-6">
                            
                        </div>
                        <div class="col-6 text-end">
                            <a href="{{ route('payroll.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="mdi mdi-arrow-left"></i> Back
                            </a>
                        </div>
                    </div>

                    @if($audits->isEmpty())
                        <div class="alert alert-info">No audit records found for this employee.</div>
                    @else
                        <div class="card">
                            @foreach($audits as $audit)
                                <div class="audit-row">
                                    <span class="audit-field-chip">{{ $audit->program ?? 'Payroll Master' }}</span>
                                    <div class="audit-values">
                                        {{ $audit->remarks }}
                                        @if(!empty($audit->internal_remarks))
                                            <span class="d-block text-muted" style="font-size:.75rem;" title="{{ $audit->internal_remarks }}">
                                                {{ \Illuminate\Support\Str::limit($audit->internal_remarks, 80) }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="audit-meta">
                                        {{ \Carbon\Carbon::parse($audit->date . ' ' . $audit->time)->format('d M Y, h:i A') }}<br>
                                        by {{ $audit->changed_by }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
