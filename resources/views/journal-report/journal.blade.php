@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    /* ============================================================
   1) Constrain the scroll area so the header can actually "stick"
   ============================================================ */
.jr-card .table-responsive{
  
    overflow: auto;
    
}

/* ============================================================
   2) Sticky header row (stays at the top while scrolling down)
   ============================================================ */
.jr-table thead th{
    position: sticky;
    top: 0;
    z-index: 3;
    /* the original background-color is already set via
       .jr-table thead th, keep it so purple bar stays solid */
    background: var(--jr-primary);
}

/* ============================================================
   3) Sticky first column (#) so row context stays visible
      while scrolling right.  Because the header cell is BOTH
      sticky-top and sticky-left, its z-index must be highest.  */
.jr-table tbody td:first-child{
    position: sticky;
    left: 0;
    z-index: 1;
    background:#fff;
}
.jr-table tbody tr:nth-child(even) td:first-child{
    background: var(--jr-bg-soft);
}
.jr-table tbody tr:hover td:first-child{
    background:#eef0fe;
}
.jr-table thead th:first-child{
    left: 0;
    z-index: 4;          /* above both the sticky-left body cells and the sticky-top header */
}

/* ============================================================
   4) Force narration to wrap and stop it from stretching the table
   ============================================================ */
.jr-table td,
.jr-table th{
    white-space: normal !important;
    word-break: break-word;
    overflow-wrap: anywhere;
}
/* Optional: cap the narration column so a monster row doesn't blow up the table */
.jr-narration{
    max-width: 480px;
}
    .jr-page{--jr-primary:#4f46e5;--jr-primary-dark:#4338ca;--jr-ink:#1e1b3a;--jr-muted:#6b7280;--jr-border:#e7e5f5;--jr-bg-soft:#f7f7fc;}
    .jr-page h4{font-weight:700;color:var(--jr-ink);margin-bottom:0;}
    .jr-toolbar{background:#fff;border:1px solid var(--jr-border);border-radius:14px;box-shadow:0 1px 3px rgba(30,27,58,.04);padding:1.25rem 1.5rem;}
    .jr-toolbar label{font-size:.78rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em;color:var(--jr-muted);margin-bottom:.35rem;display:block;}
    .jr-toolbar .form-control,
    .jr-toolbar .select2-container .select2-selection{border-radius:10px;border-color:var(--jr-border);min-height:42px;}
    .select2-container .select2-selection--single{display:flex;align-items:center;}
    .select2-container--default .select2-selection--single .select2-selection__rendered{line-height:normal;}
    .jr-doc-type-badge{display:flex;align-items:center;gap:.4rem;background:var(--jr-bg-soft);color:var(--jr-primary-dark);border:1px solid var(--jr-border);border-radius:10px;padding:.5rem .9rem;font-weight:600;font-size:.9rem;min-height:42px;}
    .jr-btn-primary{background:var(--jr-primary);border-color:var(--jr-primary);border-radius:10px;font-weight:600;padding:.55rem 1.1rem;}
    .jr-btn-primary:hover{background:var(--jr-primary-dark);border-color:var(--jr-primary-dark);color:#fff;}
    .jr-btn-outline{border-radius:10px;font-weight:600;padding:.55rem 1.1rem;border:1px solid var(--jr-border);color:var(--jr-ink);background:#fff;}
    .jr-btn-outline:hover{background:var(--jr-bg-soft);color:var(--jr-ink);}
    .jr-btn-outline.disabled{pointer-events:none;opacity:.5;}
    .jr-card{background:#fff;border:1px solid var(--jr-border);border-radius:14px;box-shadow:0 1px 3px rgba(30,27,58,.04);overflow:hidden;}
    .jr-table{table-layout:fixed;}
    .jr-table thead th{background:var(--jr-primary);color:#fff;font-size:.78rem;text-transform:uppercase;letter-spacing:.04em;font-weight:600;border:none;padding:.9rem 1rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .jr-table tbody td{padding:.85rem 1rem;vertical-align:middle;font-size:.92rem;color:var(--jr-ink);border-bottom:1px solid var(--jr-border);border-top:none;overflow-wrap:break-word;}
    .jr-table tbody tr:nth-child(even){background:var(--jr-bg-soft);}
    .jr-table tbody tr:hover{background:#eef0fe;}
    .jr-amount{font-variant-numeric:tabular-nums;text-align:right !important;}
    .jr-date{white-space:nowrap;}
    .jr-table tfoot td{padding:.95rem 1rem;font-weight:700;border-top:2px solid var(--jr-primary);background:var(--jr-bg-soft);}
    .jr-total-label{color:var(--jr-primary-dark);text-transform:uppercase;font-size:.8rem;letter-spacing:.04em;}
    .jr-empty{padding:4rem 1rem;text-align:center;color:var(--jr-muted);}
    .jr-empty i{font-size:2.4rem;color:var(--jr-border);margin-bottom:.75rem;display:block;}
    .jr-narration{color:var(--jr-muted);font-size:.85rem;}
    @media print{.jr-no-print{display:none !important;}}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Journal Report</h1></div><div class="mz-right mz-hero-acts"></div></div>
      <div class="skin-plain jr-page">

    

    <form method="GET" class="jr-toolbar mb-4 jr-no-print">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-5 col-lg-4">
                <label>Reference No</label>
                <select name="reference_no" id="reference_no" class="form-control select2" style="width:100%;">
                    @if($reference_no)
                        <option value="{{ $reference_no }}" selected>{{ $reference_no }}</option>
                    @endif
                </select>
            </div>

            @if(isset($bill_type) && $bill_type)
                <div class="col-12 col-md-4 col-lg-3">
                    <label>Document Type</label>
                    <div class="jr-doc-type-badge">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>{{ ucwords($bill_type) }}</span>
                    </div>
                </div>
            @endif

            <div class="col-12 col-md-3 col-lg-5 d-flex gap-2 justify-content-md-end">
                <button class="btn jr-btn-primary text-white flex-shrink-0">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <a href="{{ route('journal-report.print', ['reference_no' => $reference_no]) }}"
                   target="_blank"
                   class="btn jr-btn-outline flex-shrink-0 {{ $reference_no ? '' : 'disabled' }}">
                    <i class="bi bi-printer me-1"></i> Print
                </a>
            </div>
        </div>
    </form>

    <div class="jr-card">
        @forelse($transactions as $key => $txn)
            @if($loop->first)
            <div class="table-responsive">
                <table class="table jr-table mb-0">
                    <colgroup>
                        <col style="width:4%;">
                        <col style="width:11%;">
                        <col style="width:20%;">
                        <col style="width:11%;">
                        <col style="width:11%;">
                        <col style="width:43%;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th style="white-space:nowrap;">Date</th>
                            <th>Account</th>
                            <th class="text-end" style="text-align:right !important;">Dr</th>
                            <th class="text-end" style="text-align:right !important;">Cr</th>
                            <th>Narration</th>
                        </tr>
                    </thead>
                    <tbody>
            @endif
                        <tr>
                            <td class="text-muted">{{ $key + 1 }}</td>
                            <td class="jr-date">{{ sys_date($txn->date) }}</td>
                            <td class="fw-semibold">{{ $txn->accountHead->name ?? 'N/A' }}</td>
                            <td class="jr-amount text-end">{{ $txn->dr ? number_format($txn->dr, $currencyDecimals ?? 2) : '' }}</td>
                            <td class="jr-amount text-end">{{ $txn->cr ? number_format($txn->cr, $currencyDecimals ?? 2) : '' }}</td>
                            <td class="jr-narration">{{ $txn->narration }}</td>
                        </tr>
            @if($loop->last)
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="jr-total-label">Total</td>
                            <td class="jr-amount text-end">{{ number_format($total_dr, $currencyDecimals ?? 2) }}</td>
                            <td class="jr-amount text-end">{{ number_format($total_cr, $currencyDecimals ?? 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        @empty
            <div class="jr-empty">
                @if($reference_no)
                    <i class="bi bi-inbox"></i>
                    No records found for <strong>{{ $reference_no }}</strong>.
                @else
                    <i class="bi bi-search"></i>
                    Search for a reference number to view its journal entries.
                @endif
            </div>
        @endforelse
    </div>
</div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
    $(document).ready(function () {
        $('#reference_no').select2({
            placeholder: "Search Reference No (latest shown first)",
            allowClear: true,
            ajax: {
                url: '{{ route("get.reference.nos") }}',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        search: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        }).on('select2:select', function () {
            $(this).closest('form').submit();
        }).on('select2:clear', function () {
            $(this).closest('form').submit();
        });
    });
</script>
@endsection
