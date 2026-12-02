@extends('layouts.layout')
@section('content')
{{-- (2026-11-18) inside the normal layout (menu and top bar) with the modern header; the matching screen,
     its forms and scripts are unchanged. The page's own styles are scoped to .brx so they no longer
     restyle the menu and the rest of the layout. --}}
@include('partials.mz-style')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>

        .brx * { box-sizing: border-box; }

        

        .brx .container-fluid { max-width: 100%; padding: 0 15px; }

        .brx .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .brx .card-header {
            padding: 15px 20px;
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brx .card-body { padding: 20px; }

        .brx .info-box {
            padding: 20px;
            border-radius: 8px;
            color: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .brx .info-box.bg-info { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); }
        .brx .info-box.bg-success { background: linear-gradient(135deg, #28a745 0%, #218838 100%); }
        .brx .info-box.bg-warning { background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); }
        .brx .info-box.bg-secondary { background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%); }

        .brx .info-box-number { font-size: 28px; font-weight: bold; display: block; margin-top: 5px; }
        .brx .info-box-text { font-size: 14px; opacity: 0.9; text-transform: uppercase; letter-spacing: 0.5px; }

        .brx .progress { height: 30px; background-color: #e9ecef; border-radius: 15px; overflow: hidden; }
        .brx .progress-bar {
            display: flex; align-items: center; justify-content: center;
            font-weight: 600; font-size: 14px; transition: width 0.6s ease;
        }

        .brx .badge { display: inline-block; padding: 5px 10px; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .brx .badge-success { background-color: #28a745; color: white; }
        .brx .badge-warning { background-color: #ffc107; color: #212529; }
        .brx .badge-info { background-color: #17a2b8; color: white; }
        .brx .badge-danger { background-color: #dc3545; color: white; }
        .brx .badge-secondary { background-color: #6c757d; color: white; }
        .brx .badge-light { background-color: #f8f9fa; color: #212529; padding: 5px 10px; }

        .brx .statement-box { border: 2px solid transparent; transition: all 0.3s; margin-bottom: 15px; }
        .brx .statement-box.border-success { border-color: #28a745; }
        .brx .statement-box.border-warning { border-color: #ffc107; }
        .brx .statement-box.border-info { border-color: #17a2b8; }
        .brx .statement-box.border-danger { border-color: #dc3545; }
        .brx .statement-box:hover { box-shadow: 0 4px 15px rgba(0,0,0,0.15); transform: translateY(-2px); }

        .brx .gl-item { cursor: grab; user-select: none; transition: all 0.2s; border: 1px solid #dee2e6; margin-bottom: 10px; }
        .brx .gl-item:hover { background-color: #f8f9fa; transform: translateX(5px); box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .brx .gl-item.dragging { opacity: 0.5; transform: scale(0.98); }

        /* Highlight GL item when it is ticked for composite */
        .brx .gl-item.composite-selected {
            border-color: #6f42c1 !important;
            background-color: #f3f0ff !important;
        }

        .brx .drop-zone {
            border: 2px dashed #dee2e6;
            background-color: #f8f9fa;
            min-height: 60px;
            padding: 15px;
            text-align: center;
            transition: all 0.3s;
            border-radius: 8px;
            margin-top: 15px;
        }
        .brx .drop-zone.drag-over {
            background-color: #e3f2fd;
            border-color: #2196f3;
            transform: scale(1.02);
            box-shadow: 0 0 15px rgba(33,150,243,0.3);
        }

        /* ── Composite match panel ── */
        .brx .composite-panel {
            border: 1px dashed #6f42c1;
            border-radius: 6px;
            background-color: #faf8ff;
            margin-top: 12px;
            padding: 10px 12px;
        }
        .brx .composite-panel .composite-title {
            font-size: 12px;
            font-weight: 600;
            color: #6f42c1;
            margin-bottom: 6px;
        }
        .brx .composite-tags {
            min-height: 28px;
            background: #f1eeff;
            border-radius: 4px;
            padding: 5px 8px;
            font-size: 11px;
            margin-bottom: 8px;
        }
        .brx .composite-net-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            font-size: 12px;
        }
        .brx .badge-composite { background-color: #6f42c1; color: white; font-size: 11px; }

        /* GL checkbox */
        .brx .gl-composite-checkbox {
            width: 15px; height: 15px;
            cursor: pointer;
            accent-color: #6f42c1;
            flex-shrink: 0;
        }

        .brx .suggestion-item {
            background-color: #d4edda;
            border-left: 4px solid #28a745;
            padding: 10px;
            margin-bottom: 8px;
            border-radius: 4px;
            transition: all 0.2s;
        }
        .brx .suggestion-item:hover { background-color: #c3e6cb; transform: translateX(5px); }

        .brx .btn { display: inline-block; padding: 8px 16px; border-radius: 4px; border: none; cursor: pointer; font-size: 14px; font-weight: 500; transition: all 0.2s; }
        .brx .btn-sm { padding: 4px 8px; font-size: 12px; }
        .brx .btn-success { background-color: #28a745; color: white; }
        .brx .btn-success:hover { background-color: #218838; }
        .brx .btn-danger { background-color: #dc3545; color: white; }
        .brx .btn-danger:hover { background-color: #c82333; }
        .brx .btn-warning { background-color: #ffc107; color: #212529; }
        .brx .btn-warning:hover { background-color: #e0a800; }
        .brx .btn-secondary { background-color: #6c757d; color: white; }
        .brx .btn-secondary:hover { background-color: #5a6268; }
        .brx .btn-purple { background-color: #6f42c1; color: white; }
        .brx .btn-purple:hover { background-color: #5a32a3; }
        .brx .btn:disabled { opacity: 0.6; cursor: not-allowed; }
        .brx .btn-block { width: 100%; }

        .brx .form-control { width: 100%; padding: 8px 12px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 14px; }
        .brx .form-control:focus { outline: none; border-color: #80bdff; box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25); }

        .brx .alert { padding: 12px 20px; border-radius: 4px; margin-bottom: 20px; }
        .brx .alert-success { background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .brx .alert-danger { background-color: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .brx .alert-info { background-color: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }

        .brx .btn-close { float: right; background: none; border: none; font-size: 20px; cursor: pointer; padding: 0 5px; }

        .brx .row { display: flex; flex-wrap: wrap; margin: 0 -10px; }
        .brx .col-md-2, .brx .col-md-3, .brx .col-md-4, .brx .col-md-6, .brx .col-md-12 { padding: 0 10px; }
        .brx .col-md-2 { width: 16.666%; }
        .brx .col-md-3 { width: 25%; }
        .brx .col-md-4 { width: 33.333%; }
        .brx .col-md-6 { width: 50%; }
        .brx .col-md-12 { width: 100%; }

        .brx .mb-2 { margin-bottom: 10px; }
        .brx .mb-3 { margin-bottom: 15px; }
        .brx .mb-4 { margin-bottom: 20px; }
        .brx .mt-1 { margin-top: 5px; }
        .brx .mt-2 { margin-top: 10px; }
        .brx .mt-3 { margin-top: 15px; }
        .brx .mt-4 { margin-top: 20px; }
        .brx .ml-1 { margin-left: 5px; }
        .brx .ml-2 { margin-left: 10px; }
        .brx .mr-1 { margin-right: 5px; }
        .brx .p-2 { padding: 10px; }
        .brx .p-3 { padding: 15px; }
        .brx .px-1 { padding-left: 5px; padding-right: 5px; }

        .brx .d-flex { display: flex; }
        .brx .justify-content-between { justify-content: space-between; }
        .brx .align-items-center { align-items: center; }
        .brx .flex-wrap { flex-wrap: wrap; }
        .brx .text-right { text-align: right; }
        .brx .text-center { text-align: center; }
        .brx .text-muted { color: #6c757d; }
        .brx .text-success { color: #28a745; }
        .brx .text-danger { color: #dc3545; }
        .brx .text-primary { color: #007bff; }
        .brx .text-purple { color: #6f42c1; }
        .brx .font-weight-bold { font-weight: 700; }
        .brx .float-right { float: right; }
        .brx .position-fixed { position: fixed; }
        .brx .d-inline { display: inline; }
        .brx .d-inline-block { display: inline-block; }
        .brx .border-dashed { border-style: dashed !important; }
        .brx .rounded { border-radius: 8px; }

        .brx .custom-notification {
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            animation: slideIn 0.3s ease-out;
            z-index: 9999;
        }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to   { transform: translateX(0);    opacity: 1; }
        }

        .brx hr { margin: 15px 0; border: 0; border-top: 1px solid #dee2e6; }

        .brx #statement-list::-webkit-scrollbar, .brx #gl-list::-webkit-scrollbar { width: 8px; }
        .brx #statement-list::-webkit-scrollbar-track, .brx #gl-list::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 4px; }
        .brx #statement-list::-webkit-scrollbar-thumb, .brx #gl-list::-webkit-scrollbar-thumb { background: #888; border-radius: 4px; }
        .brx #statement-list::-webkit-scrollbar-thumb:hover, .brx #gl-list::-webkit-scrollbar-thumb:hover { background: #555; }

        @media (max-width: 768px) {
            .brx .col-md-2, .brx .col-md-3, .brx .col-md-4, .brx .col-md-6 { width: 100%; margin-bottom: 10px; }
            .brx .info-box-number { font-size: 20px; }
            .brx .card-header h5 { font-size: 16px; }
            .brx .progress-bar { font-size: 12px; }
        }
    
        /* (2026-11-18) modern look on top of the page's own styles (all scoped to .brx) */
        .brx { font-family: inherit; color:#1f2937; }
        .brx > .container-fluid { padding:0; }
        .brx .card { border:1px solid #e6e8f0; border-radius:14px; box-shadow:0 1px 2px rgba(16,24,40,.04); }
        .brx .card-header { background:#fff; border-bottom:1px solid #eef0f5; border-radius:14px 14px 0 0; }
        .brx .card-header h5, .brx .card-header h4 { font-size:.95rem; font-weight:800; }
        .brx .card-header.bg-primary { background:linear-gradient(135deg, #4f46e5, #6d28d9) !important; color:#fff; }
        .brx .info-box { border-radius:14px; padding:14px 16px; box-shadow:none; background:#fff !important; color:#111827; border:1px solid #e6e8f0; }
        .brx .info-box .info-box-text { font-size:.66rem; font-weight:800; letter-spacing:.06em; color:#6b7280; opacity:1; }
        .brx .info-box .info-box-number { font-size:1.35rem; font-weight:800; font-variant-numeric:tabular-nums; }
        .brx .info-box.bg-info { border-top:3px solid #0ea5e9; }
        .brx .info-box.bg-success { border-top:3px solid #16a34a; }
        .brx .info-box.bg-warning { border-top:3px solid #f59e0b; }
        .brx .info-box.bg-secondary { border-top:3px solid #4f46e5; background:#f5f6ff !important; }
        .brx .progress { height:12px; border-radius:999px; background:#eef0f5; }
        .brx .progress-bar { font-size:0; }
        .brx .badge { border-radius:999px; font-weight:700; padding:3px 9px; font-size:.72rem; }
        .brx .badge-success { background:#dcfce7; color:#15803d; }
        .brx .badge-warning { background:#fef3c7; color:#92400e; }
        .brx .badge-info { background:#e0f2fe; color:#0369a1; }
        .brx .badge-danger { background:#fee2e2; color:#b91c1c; }
        .brx .badge-secondary { background:#f3f4f6; color:#374151; }
        .brx .badge-light { background:rgba(255,255,255,.22); color:inherit; }
        .brx .form-control { height:38px; border-radius:9px; border-color:#d9dce8; font-size:.86rem; }
        .brx .form-control:focus { border-color:#4f46e5; box-shadow:var(--mz-focus-ring); }
        .brx .btn { border-radius:8px; font-weight:700; font-size:.8rem; }
        .brx .btn-secondary { background:#fff; color:#374151; border:1px solid #d9dce8; }
        .brx .btn-secondary:hover { background:#f5f6ff; color:#4338ca; }
        .brx .statement-box { border-radius:12px; border-width:1px; border-left-width:4px; }
        .brx .statement-box:hover { transform:none; box-shadow:0 6px 18px rgba(17,24,39,.08); }
        .brx .gl-item { border-radius:10px; }
        .brx .gl-item:hover { transform:none; }
        .brx .drop-zone { border-radius:10px; border-color:#c7cbe0; background:#fafbff; }
        .brx .suggestion-item { border-radius:8px; }
        .brx hr { border-top-color:#eef0f5; }
        .brx .text-primary { color:#4338ca; }
        /* (2026-11-18) polish: same height for the filter row, matching panel headers, quieter GL header select */
        .brx #clearFilters { height:38px; }
        .brx .card-header.bg-success { background:linear-gradient(135deg, #059669, #047857) !important; color:#fff; }
        .brx .card-header .form-control, .brx .card-header select { height:32px; padding:4px 10px; width:auto; min-width:140px; border-radius:8px; border:0; font-size:.82rem; margin:0; }
        /* both panel headers the same height, whether or not they hold a dropdown */
        .brx .card-header.bg-primary, .brx .card-header.bg-success { min-height:58px; padding:10px 18px; display:flex; align-items:center; gap:10px; }
        .brx .card-header.bg-primary h5, .brx .card-header.bg-success h5 { margin:0; line-height:1.2; }
        .brx #statement-list > .statement-box .card-body, .brx .gl-item .card-body { padding:14px 16px; }

</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Bank reconciliation · Session #{{ $session->id }}</h1>
          <p>Advanced matching · {{ \Carbon\Carbon::parse($session->from_date)->format('d-M-Y') }} to {{ \Carbon\Carbon::parse($session->to_date)->format('d-M-Y') }} · {{ ucfirst(str_replace('_', ' ', $session->status)) }}</p>
        </div>
        <div class="mz-right"><a class="mz-hb" href="{{ url('bank-reconciliation') }}"><i class="mdi mdi-arrow-left"></i> Back</a></div>
      </div>
      <div class="brx">

    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">

                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show m-3" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0 mt-2">
                                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                            <button type="button" class="btn-close" data-dismiss="alert" aria-label="Close">×</button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show m-3" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-dismiss="alert" aria-label="Close">×</button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show m-3" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-dismiss="alert" aria-label="Close">×</button>
                        </div>
                    @endif

                    <div class="card-body">

                        {{-- Summary Cards --}}
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="info-box bg-info">
                                    <div class="info-box-content">
                                        <span class="info-box-text">Opening Balance</span>
                                        <span class="info-box-number">{{ number_format($session->opening_balance,$currencyDecimals ?? 2) }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="info-box bg-success">
                                    <div class="info-box-content">
                                        <span class="info-box-text">Total Deposits</span>
                                        <span class="info-box-number">{{ number_format($session->total_deposits ?? 0,$currencyDecimals ?? 2) }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="info-box bg-warning">
                                    <div class="info-box-content">
                                        <span class="info-box-text">Total Withdrawals</span>
                                        <span class="info-box-number">{{ number_format($session->total_withdrawals ?? 0,$currencyDecimals ?? 2) }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="info-box bg-secondary">
                                    <div class="info-box-content">
                                        <span class="info-box-text">Calculated Closing</span>
                                        <span class="info-box-number">{{ number_format($session->calculated_closing_balance ?? 0,$currencyDecimals ?? 2) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Progress Bar --}}
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="progress">
                                    @if($session->matched_lines > 0)
                                        <div class="progress-bar bg-success" style="width: {{ ($session->matched_lines / max($session->total_lines, 1)) * 100 }}%" title="Matched: {{ $session->matched_lines }}">
                                            {{ round(($session->matched_lines / max($session->total_lines, 1)) * 100) }}% Matched
                                        </div>
                                    @endif
                                    @if($session->partial_lines > 0)
                                        <div class="progress-bar bg-warning" style="width: {{ ($session->partial_lines / max($session->total_lines, 1)) * 100 }}%" title="Partial: {{ $session->partial_lines }}">
                                            {{ round(($session->partial_lines / max($session->total_lines, 1)) * 100) }}% Partial
                                        </div>
                                    @endif
                                    @if($session->needs_review_lines > 0)
                                        <div class="progress-bar bg-info" style="width: {{ ($session->needs_review_lines / max($session->total_lines, 1)) * 100 }}%" title="Needs Review: {{ $session->needs_review_lines }}">
                                            {{ round(($session->needs_review_lines / max($session->total_lines, 1)) * 100) }}% Review
                                        </div>
                                    @endif
                                    @if($session->unmatched_lines > 0)
                                        <div class="progress-bar bg-danger" style="width: {{ ($session->unmatched_lines / max($session->total_lines, 1)) * 100 }}%" title="Unmatched: {{ $session->unmatched_lines }}">
                                            {{ round(($session->unmatched_lines / max($session->total_lines, 1)) * 100) }}% Unmatched
                                        </div>
                                    @endif
                                </div>
                                <div class="d-flex justify-content-between mt-1">
                                    <small><span class="badge badge-success">Matched: {{ $session->matched_lines }}</span></small>
                                    <small><span class="badge badge-warning">Partial: {{ $session->partial_lines }}</span></small>
                                    <small><span class="badge badge-info">Needs Review: {{ $session->needs_review_lines }}</span></small>
                                    <small><span class="badge badge-danger">Unmatched: {{ $session->unmatched_lines }}</span></small>
                                    <small><span class="badge badge-secondary">Total: {{ $session->total_lines }}</span></small>
                                </div>
                            </div>
                        </div>

                        {{-- Search and Filter Bar --}}
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <input type="text" id="searchInput" class="form-control" placeholder="Search in descriptions... (Ctrl+F)">
                            </div>
                            <div class="col-md-3">
                                <select id="filterStatus" class="form-control">
                                    <option value="">All Status</option>
                                    <option value="unmatched" selected>Unmatched</option>
                                    <option value="needs_review">Needs Review</option>
                                    <option value="partial">Partial</option>
                                    <option value="matched">Matched</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select id="filterType" class="form-control">
                                    <option value="">All Types</option>
                                    <option value="deposit">Deposits Only</option>
                                    <option value="withdrawal">Withdrawals Only</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button id="clearFilters" class="btn btn-secondary btn-block">Clear Filters</button>
                            </div>
                        </div>

                        <div class="row">

                            {{-- ══════════════════════════════════════════════════
                                 LEFT PANEL: Bank Statement Lines
                            ══════════════════════════════════════════════════ --}}
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center"
                                         style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);">
                                        <h5 class="mb-0">Bank Statement Lines</h5>
                                        <span class="badge badge-light">{{ $session->statementLines->count() }} lines</span>
                                    </div>
                                    <div class="card-body" style="max-height: 700px; overflow-y: auto;" id="statement-list">

                                        @php
                                            // Each GL suggestion renders for the FIRST statement line
                                            // that claims it only. This is the blade-side guard
                                            // against duplicate suggestions caused by stale DB rows.
                                            $bladeClaimed = [];
                                        @endphp

                                        @forelse($session->statementLines as $line)
                                            @php
                                                $amount    = $line->withdrawal > 0 ? $line->withdrawal : $line->deposit;
                                                $remaining = round($amount - ($line->matched_amount ?? 0), (int) ($currencyDecimals ?? 2));
                                                $type      = $line->withdrawal > 0 ? 'withdrawal' : 'deposit';
                                                $txnDate   = \Carbon\Carbon::parse($line->txn_date)->format('d-m-Y');

                                                $confirmedMatches = $line->matches->where('status', 'confirmed');

                                                // Only show suggested matches whose GL hasn't already
                                                // been claimed by an earlier statement line in this render.
                                                $suggestedMatches = $line->matches->where('status', 'suggested')
                                                    ->filter(fn($m) => !in_array($m->account_transaction_id, $bladeClaimed, true));

                                                // Claim all GL IDs surfaced for this line so they
                                                // don't appear again on any subsequent line.
                                                foreach ($suggestedMatches as $sm) {
                                                    $bladeClaimed[] = $sm->account_transaction_id;
                                                }
                                            @endphp

                                            <div class="card statement-box
                                                    {{ $line->match_status == 'matched'      ? 'border-success' :
                                                       ($line->match_status == 'partial'     ? 'border-warning' :
                                                       ($line->match_status == 'needs_review'? 'border-info'    : 'border-danger')) }}"
                                                 data-id="{{ $line->id }}"
                                                 data-amount="{{ $remaining }}"
                                                 data-total="{{ $amount }}"
                                                 data-type="{{ $type }}"
                                                 data-status="{{ $line->match_status }}"
                                                 data-description="{{ strtolower($line->description ?? '') }}">

                                                <div class="card-body">

                                                    {{-- Header Row --}}
                                                    <div class="row">
                                                        <div class="col-8">
                                                            <strong>{{ $txnDate }}</strong>
                                                            @if($line->value_date)
                                                                <br><small class="text-muted">Value Date: {{ \Carbon\Carbon::parse($line->value_date)->format('d-m-Y') }}</small>
                                                            @endif
                                                            <br>
                                                            <small>{{ $line->description ?? 'No description' }}</small>
                                                            @if($line->cheque_number)
                                                                <br><span class="badge badge-info">Cheque: {{ $line->cheque_number }}</span>
                                                            @endif
                                                            @if($line->transaction_id)
                                                                <br><span class="badge badge-secondary">Ref: {{ $line->transaction_id }}</span>
                                                            @endif
                                                        </div>
                                                        <div class="col-4 text-right">
                                                            @if($line->withdrawal > 0)
                                                                <span class="text-danger font-weight-bold">-{{ number_format($line->withdrawal,$currencyDecimals ?? 2) }}</span>
                                                            @else
                                                                <span class="text-success font-weight-bold">+{{ number_format($line->deposit,$currencyDecimals ?? 2) }}</span>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <hr>

                                                    {{-- Match Status Row --}}
                                                    <div class="row">
                                                        <div class="col-6">
                                                            <small>Matched:</small><br>
                                                            <strong class="text-primary">{{ number_format($line->matched_amount ?? 0,$currencyDecimals ?? 2) }}</strong>
                                                        </div>
                                                        <div class="col-6">
                                                            <small>Remaining:</small><br>
                                                            <strong class="{{ $remaining > 0 ? 'text-danger' : 'text-success' }}">
                                                                {{ number_format($remaining,$currencyDecimals ?? 2) }}
                                                            </strong>
                                                        </div>
                                                    </div>

                                                    {{-- Status Badge --}}
                                                    <div class="mt-2">
                                                        @if($line->match_status == 'matched')
                                                            <span class="badge badge-success">Fully Matched</span>
                                                        @elseif($line->match_status == 'partial')
                                                            <span class="badge badge-warning">Partially Matched</span>
                                                        @elseif($line->match_status == 'needs_review')
                                                            <span class="badge badge-info">Needs Review</span>
                                                        @else
                                                            <span class="badge badge-danger">Unmatched</span>
                                                        @endif
                                                    </div>

                                                    {{-- Cheque Return + Find Suggestions buttons --}}
                                                    @if($session->status != 'locked' && $line->match_status != 'matched')
                                                        <div class="mt-2" style="display:flex;gap:6px;flex-wrap:wrap;">
                                                            <button class="btn btn-sm btn-warning mark-bank-only" data-id="{{ $line->id }}">
                                                                <i class="fas fa-exchange-alt"></i> Cheque Return
                                                            </button>
                                                            @if(in_array($line->match_status, ['unmatched','needs_review']) && $suggestedMatches->count() === 0)
                                                                <button class="btn btn-sm btn-info find-suggestions" data-id="{{ $line->id }}">
                                                                    <i class="fas fa-search"></i> Find Suggestions
                                                                </button>
                                                            @endif
                                                        </div>
                                                    @endif

                                                    {{-- Confirmed Matches --}}
                                                    @if($confirmedMatches->count() > 0)
                                                        <div class="mt-3">
                                                            <small class="text-muted">Matched Transactions:</small>
                                                            <div class="mt-1">
                                                                @foreach($confirmedMatches as $match)
                                                                    <div class="badge badge-info p-2 mb-1 mr-1 d-inline-flex align-items-center"
                                                                         style="font-size:12px; background-color:#17a2b8; color:white;">
                                                                        <span class="badge badge-light text-dark ml-1" style="font-size:10px;">
                                                                            @if(optional($match->accountTransaction)->reference_no)
                                                                                Doc No: {{ optional($match->accountTransaction)->reference_no }} &mdash;
                                                                            @endif
                                                                            {{ number_format($match->matched_amount,$currencyDecimals ?? 2) }}
                                                                        </span>
                                                                        @if($match->match_type === 'composite')
                                                                            <span class="badge badge-composite ml-1" style="font-size:9px;">composite</span>
                                                                        @endif
                                                                        @if($session->status != 'locked')
                                                                            <button class="btn btn-sm btn-danger p-0 px-1 ml-1 unmatch-btn"
                                                                                    data-match-id="{{ $match->id }}"
                                                                                    style="background-color:#dc3545;color:white;border:none;border-radius:3px;"
                                                                                    title="Unmatch">×</button>
                                                                        @endif
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    @endif

                                                    {{-- Suggested Matches --}}
                                                    @if($suggestedMatches->count() > 0 && $remaining > 0)
                                                        <div class="mt-3 p-2" style="background-color:#e8f5e9; border-left:3px solid #4caf50;">
                                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                                <small class="text-success font-weight-bold">
                                                                    <i class="fas fa-lightbulb"></i> Suggested Matches ({{ $suggestedMatches->count() }})
                                                                </small>
                                                                @if($suggestedMatches->count() > 1)
                                                                    <button class="btn btn-sm btn-outline-success accept-all-suggestions"
                                                                            data-statement-id="{{ $line->id }}">
                                                                        Accept All
                                                                    </button>
                                                                @endif
                                                            </div>

                                                            @foreach($suggestedMatches as $suggestion)
                                                                @php $glEntry = $glEntries->firstWhere('id', $suggestion->account_transaction_id); @endphp
                                                                @if($glEntry && $glEntry->remaining > 0)
                                                                    @php
                                                                        $sugNarration = $glEntry->narration ?? $glEntry->description ?? '';
                                                                        $sugChqDisplay = null;
                                                                        if (preg_match('/Chq#(\d+)/i', $sugNarration, $sc)) {
                                                                            $sugChqDisplay = ltrim($sc[1], '0') ?: '0';
                                                                        } elseif (preg_match('/(?:cheque?\s*(?:no|#|:)?\s*|chq\s*)(\d{3,6})/i', $sugNarration, $sc)) {
                                                                            $sugChqDisplay = ltrim($sc[1], '0') ?: '0';
                                                                        }
                                                                    @endphp
                                                                    <div class="suggestion-item p-2 mb-2 d-flex justify-content-between align-items-center">
                                                                        <div style="flex:1;">
                                                                            <div class="d-flex justify-content-between">
                                                                                <div>
                                                                                    <small><strong>{{ \Carbon\Carbon::parse($glEntry->date)->format('d-m-Y') }}</strong></small>
                                                                                    @if($glEntry->reference_no)
                                                                                        <span class="badge badge-secondary ml-1" style="font-size:10px;">
                                                                                            Doc No: {{ $glEntry->reference_no ?? '' }}
                                                                                        </span>
                                                                                    @endif
                                                                                    @if($sugChqDisplay)
                                                                                        <span class="badge ml-1" style="background-color:#6f42c1;color:white;font-size:10px;">Chq# {{ $sugChqDisplay }}</span>
                                                                                    @endif
                                                                                </div>
                                                                                <small class="text-primary font-weight-bold">
                                                                                    {{ number_format($suggestion->matched_amount,$currencyDecimals ?? 2) }}
                                                                                </small>
                                                                            </div>
                                                                            <small class="text-muted d-block">{{ $glEntry->description ?? 'No description' }}</small>
                                                                            <div class="mt-1 d-flex align-items-center flex-wrap">
                                                                                @if(isset($suggestion->match_confidence) && $suggestion->match_confidence == 'high')
                                                                                    <span class="badge badge-success mr-1">High Confidence</span>
                                                                                @else
                                                                                    <span class="badge badge-warning mr-1">Suggested</span>
                                                                                @endif
                                                                                @if($glEntry->type == 'debit')
                                                                                    <span class="badge badge-success mr-1" style="font-size:10px;">DEPOSIT</span>
                                                                                @else
                                                                                    <span class="badge badge-danger mr-1" style="font-size:10px;">WITHDRAWAL</span>
                                                                                @endif
                                                                                <small class="text-muted">Available: <strong>{{ number_format($glEntry->remaining,$currencyDecimals ?? 2) }}</strong></small>
                                                                            </div>
                                                                        </div>
                                                                        <button class="btn btn-sm btn-success ml-2 accept-suggestion"
                                                                                data-statement-id="{{ $line->id }}"
                                                                                data-gl-id="{{ $glEntry->id }}"
                                                                                data-amount="{{ round(min($suggestion->matched_amount, $glEntry->remaining, $remaining), 2) }}"
                                                                                title="Accept this match">
                                                                            <i class="fas fa-check"></i>
                                                                        </button>
                                                                    </div>
                                                                @endif
                                                            @endforeach
                                                        </div>
                                                    @endif

                                                    {{-- Drop Zone (single GL drag-and-drop) --}}
                                                    @if($remaining > 0 && $session->status != 'locked')
                                                        <div class="drop-zone mt-3 p-3 text-center border border-dashed rounded">
                                                            <i class="fas fa-cloud-upload-alt text-muted"></i>
                                                            <small class="text-muted d-block">Drag a GL entry here to match</small>
                                                            @if($remaining < $amount)
                                                                <small class="text-warning d-block mt-1">
                                                                    Remaining: {{ number_format($remaining,$currencyDecimals ?? 2) }}
                                                                </small>
                                                            @endif
                                                        </div>
                                                    @endif

                                                    {{-- ══ COMPOSITE MATCH PANEL ══
                                                         Shown whenever there is still a remaining balance.
                                                         User ticks GL checkboxes on the right; when their net
                                                         equals the remaining amount the "Confirm" button enables.
                                                    --}}
                                                    @if($remaining > 0 && $session->status != 'locked')
                                                        <div class="composite-panel"
                                                             id="composite-panel-{{ $line->id }}"
                                                             data-statement-id="{{ $line->id }}"
                                                             data-statement-amount="{{ $remaining }}">
                                                            <div class="composite-title">
                                                                <i class="fas fa-layer-group"></i>
                                                                Composite match &mdash; tick multiple GL entries whose net equals
                                                                <strong>{{ number_format($remaining,$currencyDecimals ?? 2) }}</strong>
                                                            </div>
                                                            <div class="composite-tags" id="composite-tags-{{ $line->id }}">
                                                                <span class="text-muted" style="font-size:11px;">No GL entries selected yet</span>
                                                            </div>
                                                            <div class="composite-net-row">
                                                                <span>Net selected:</span>
                                                                <strong id="composite-net-{{ $line->id }}" class="text-purple">0.00</strong>
                                                                <span class="text-muted">/ {{ number_format($remaining,$currencyDecimals ?? 2) }}</span>
                                                                <button class="btn btn-sm btn-purple composite-match-btn"
                                                                        style="margin-left:auto;"
                                                                        data-statement-id="{{ $line->id }}"
                                                                        data-statement-amount="{{ $remaining }}"
                                                                        disabled>
                                                                    <i class="fas fa-check-double"></i> Confirm composite
                                                                </button>
                                                                <button class="btn btn-sm btn-secondary composite-clear-btn"
                                                                        data-statement-id="{{ $line->id }}">
                                                                    Clear
                                                                </button>
                                                            </div>
                                                        </div>
                                                    @endif

                                                </div>{{-- /card-body --}}
                                            </div>{{-- /statement-box --}}

                                        @empty
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle"></i> No statement lines found.
                                                <a href="{{ route('reconciliation.edit', $session->id) }}">Upload a statement</a> to begin.
                                            </div>
                                        @endforelse

                                    </div>{{-- /statement-list --}}
                                </div>
                            </div>

                            {{-- ══════════════════════════════════════════════════
                                 RIGHT PANEL: Unreconciled GL Entries
                            ══════════════════════════════════════════════════ --}}
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center"
                                         style="background: linear-gradient(135deg, #28a745 0%, #218838 100%);">
                                        <h5 class="mb-0">Unreconciled GL Entries</h5>
                                        <div class="d-flex align-items-center" style="gap:8px;">
                                            <span class="badge badge-light" id="gl-count-badge">{{ $glEntries->count() }} entries</span>
                                            <select id="glDateFilter" class="form-control form-control-sm"
                                                    style="width:auto;font-size:12px;color:#333;padding:2px 6px;">
                                                <option value="all" selected>All dates</option>
                                                <option value="range">Session range ±30 d</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="card-body" style="max-height: 700px; overflow-y: auto;" id="gl-list">

                                        @if($glEntries->count() > 0)
                                            <div class="mb-3">
                                                <input type="text" id="glSearchInput" class="form-control" placeholder="Search GL entries...">
                                            </div>
                                        @endif

                                        @forelse($glEntries ?? [] as $gl)
                                            @if($gl->remaining > 0)
                                                @php
                                                    // Extract cheque number from narration: "Chq#000784" → "784"
                                                    $glNarration = $gl->narration ?? $gl->description ?? '';
                                                    $glChqDisplay = null;
                                                    if (preg_match('/Chq#(\d+)/i', $glNarration, $chqM)) {
                                                        $glChqDisplay = ltrim($chqM[1], '0') ?: '0';
                                                    } elseif (preg_match('/(?:cheque?\s*(?:no|#|:)?\s*|chq\s*)(\d{3,6})/i', $glNarration, $chqM)) {
                                                        $glChqDisplay = ltrim($chqM[1], '0') ?: '0';
                                                    }
                                                @endphp
                                                <div class="card mb-2 gl-item"
                                                     draggable="{{ $session->status != 'locked' ? 'true' : 'false' }}"
                                                     data-id="{{ $gl->id }}"
                                                     data-amount="{{ $gl->remaining }}"
                                                     data-type="{{ $gl->type }}"
                                                     data-ref="{{ $gl->reference_no ?? '' }}"
                                                     data-date="{{ \Carbon\Carbon::parse($gl->date)->format('Y-m-d') }}"
                                                     data-description="{{ strtolower($gl->description ?? '') }}"
                                                     data-chq="{{ $glChqDisplay ?? '' }}">
                                                    <div class="card-body p-3">
                                                        <div class="row">
                                                            <div class="col-8">
                                                                <div class="d-flex align-items-center">
                                                                    <strong>{{ \Carbon\Carbon::parse($gl->date)->format('d-m-Y') }}</strong>
                                                                    @if($gl->reconcile_status == 'partial')
                                                                        <span class="badge badge-warning ml-2">Partial</span>
                                                                    @endif
                                                                </div>
                                                                <small class="text-muted">{{ $gl->reference_no ?? 'No Ref' }}</small>
                                                                @if($glChqDisplay)
                                                                    <span class="badge ml-1" style="background-color:#6f42c1;color:white;font-size:10px;">Chq# {{ $glChqDisplay }}</span>
                                                                @endif
                                                                <br>
                                                                <small>{{ $gl->description ?? 'No description' }}</small>
                                                                <br>
                                                                <small class="badge badge-{{ $gl->type == 'debit' ? 'success' : 'danger' }}">
                                                                    {{ $gl->type_label }}
                                                                </small>
                                                            </div>
                                                            <div class="col-4 text-right">
                                                                @if(($gl->dr ?? 0) > 0)
                                                                    <span class="text-success font-weight-bold">+{{ number_format($gl->dr,$currencyDecimals ?? 2) }}</span>
                                                                @else
                                                                    <span class="text-danger font-weight-bold">-{{ number_format($gl->cr ?? 0,$currencyDecimals ?? 2) }}</span>
                                                                @endif
                                                                <br>
                                                                <small class="text-muted">Total: {{ number_format($gl->dr > 0 ? $gl->dr : $gl->cr,$currencyDecimals ?? 2) }}</small>
                                                                <br>
                                                                <small class="text-primary">Remaining: {{ number_format($gl->remaining,$currencyDecimals ?? 2) }}</small>
                                                            </div>
                                                        </div>

                                                        {{-- ── Composite checkbox ──
                                                             Only shown when the session is not locked.
                                                             Ticking this adds the entry to every composite
                                                             panel that is currently visible.
                                                        --}}
                                                        @if($session->status != 'locked')
                                                            <div class="mt-2 d-flex align-items-center" style="gap:8px;">
                                                                <input type="checkbox"
                                                                       class="gl-composite-checkbox"
                                                                       data-gl-id="{{ $gl->id }}"
                                                                       data-remaining="{{ $gl->remaining }}"
                                                                       data-type="{{ $gl->type }}"
                                                                       data-ref="{{ $gl->reference_no ?? $gl->id }}"
                                                                       data-label="{{ ($gl->reference_no ?? 'GL#'.$gl->id) }} ({{ $gl->type == 'debit' ? '+' : '-' }}{{ number_format($gl->remaining,$currencyDecimals ?? 2) }})"
                                                                       title="Add to composite match">
                                                                <small class="text-muted">Add to composite</small>
                                                            </div>
                                                        @endif

                                                    </div>
                                                </div>
                                            @endif
                                        @empty
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle"></i> No unreconciled GL entries found in the date range.
                                            </div>
                                        @endforelse

                                    </div>{{-- /gl-list --}}
                                </div>
                            </div>

                        </div>{{-- /row (two panels) --}}

                        {{-- Action Buttons --}}
                        <div class="row mt-4">
                            <div class="col-12">
                                <a href="{{ route('reconciliation.edit', $session->id) }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to Edit
                                </a>

                                @if($session->unmatched_lines > 0 && $session->status != 'locked')
                                    <form method="POST" action="{{ route('reconciliation.auto-match', $session->id) }}" class="d-inline ml-2">
                                        @csrf
                                        <button type="submit" class="btn btn-warning"
                                                onclick="return confirm('Auto-match remaining lines by amount and date?')">
                                            <i class="fas fa-magic"></i> Auto-Match Remaining ({{ $session->unmatched_lines + $session->needs_review_lines }})
                                        </button>
                                    </form>
                                @endif

                                @if($session->status != 'locked')
                                    <form method="POST" action="{{ route('reconciliation.complete', $session->id) }}" class="d-inline ml-2">
                                        @csrf
                                        <button type="submit" class="btn btn-success"
                                                onclick="return confirm('Are you sure you want to complete and lock this reconciliation?')"
                                                {{ $session->unmatched_lines > 0 || $session->needs_review_lines > 0 ? 'disabled' : '' }}>
                                            <i class="fas fa-lock"></i> Complete & Lock
                                        </button>
                                    </form>

                                    @if($session->unmatched_lines > 0 || $session->needs_review_lines > 0)
                                        <small class="text-danger ml-2">
                                            <i class="fas fa-exclamation-triangle"></i>
                                            Cannot lock: {{ $session->unmatched_lines }} unmatched, {{ $session->needs_review_lines }} need review
                                        </small>
                                    @endif
                                @endif
                            </div>
                        </div>

                    </div>{{-- /card-body --}}
                </div>{{-- /card --}}
            </div>
        </div>
    </div>


      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
    <script>
    // (2026-11-18) amounts use the company's currency decimals (3 for OMR / KWD / BHD), not always 2
    const MZ_DEC = {{ (int) ($currencyDecimals ?? 2) }};
    // Session date window for GL date-range filter
    const SESSION_FROM = '{{ $session->from_date instanceof \Carbon\Carbon ? $session->from_date->format("Y-m-d") : \Carbon\Carbon::parse($session->from_date)->format("Y-m-d") }}';
    const SESSION_TO   = '{{ $session->to_date instanceof \Carbon\Carbon ? $session->to_date->format("Y-m-d") : \Carbon\Carbon::parse($session->to_date)->format("Y-m-d") }}';

    (function () {
        'use strict';

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        // ── Drag state ──────────────────────────────────────────────────────
        let draggedItem = null;

        function init() {
            // Drag source
            document.querySelectorAll('.gl-item').forEach(item => {
                if (item.getAttribute('draggable') === 'true') {
                    item.addEventListener('dragstart', handleDragStart);
                    item.addEventListener('dragend',   handleDragEnd);
                }
            });

            // Drop targets
            document.querySelectorAll('.drop-zone').forEach(zone => {
                zone.addEventListener('dragover',  handleDragOver);
                zone.addEventListener('dragenter', handleDragEnter);
                zone.addEventListener('dragleave', handleDragLeave);
                zone.addEventListener('drop',      handleDrop);
            });

            // Statement search / filter
            const searchInput  = document.getElementById('searchInput');
            const filterStatus = document.getElementById('filterStatus');
            const filterType   = document.getElementById('filterType');
            const clearFilters = document.getElementById('clearFilters');

            if (searchInput)  searchInput.addEventListener('keyup', filterItems);
            if (filterStatus) filterStatus.addEventListener('change', filterItems);
            if (filterType)   filterType.addEventListener('change', filterItems);
            if (clearFilters) {
                clearFilters.addEventListener('click', function () {
                    if (searchInput)  searchInput.value  = '';
                    if (filterStatus) filterStatus.value = '';
                    if (filterType)   filterType.value   = '';
                    filterItems();
                });
            }

            // GL search
            const glSearchInput = document.getElementById('glSearchInput');
            if (glSearchInput) {
                glSearchInput.addEventListener('keyup', function () {
                    const term = this.value.toLowerCase().replace(/,/g, '').trim();
                    let visible = 0;
                    document.querySelectorAll('.gl-item').forEach(item => {
                        const text = item.textContent.toLowerCase().replace(/,/g, '');
                        const show = !term || text.includes(term);
                        item.style.display = show ? '' : 'none';
                        if (show) visible++;
                    });
                    let msg = document.getElementById('gl-no-results');
                    if (!msg) {
                        msg = document.createElement('div');
                        msg.id = 'gl-no-results';
                        msg.className = 'alert alert-info mt-3';
                        msg.innerHTML = '<i class="fas fa-info-circle"></i> No matching GL entries found';
                        document.getElementById('gl-list')?.appendChild(msg);
                    }
                    msg.style.display = (visible === 0 && document.querySelectorAll('.gl-item').length > 0) ? '' : 'none';
                });
            }

            // Ctrl+F → focus statement search
            document.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                    e.preventDefault();
                    document.getElementById('searchInput')?.focus();
                }
            });
        }

        // ── Drag handlers ───────────────────────────────────────────────────
        function handleDragStart(e) {
            draggedItem = this;
            e.dataTransfer.setData('text/plain', JSON.stringify({
                id:          this.dataset.id,
                amount:      parseFloat(this.dataset.amount),
                date:        this.dataset.date,
                description: this.dataset.description
            }));
            e.dataTransfer.effectAllowed = 'move';
            this.classList.add('dragging');
        }

        function handleDragEnd() {
            this.classList.remove('dragging');
            draggedItem = null;
        }

        function handleDragOver(e)  { e.preventDefault(); e.stopPropagation(); e.dataTransfer.dropEffect = 'move'; this.classList.add('drag-over'); }
        function handleDragEnter(e) { e.preventDefault(); e.stopPropagation(); this.classList.add('drag-over'); }
        function handleDragLeave(e) { e.preventDefault(); e.stopPropagation(); this.classList.remove('drag-over'); }

        function handleDrop(e) {
            e.preventDefault();
            e.stopPropagation();
            this.classList.remove('drag-over');

            const statementBox = this.closest('.statement-box');
            if (!statementBox) return;

            const statementId         = statementBox.dataset.id;
            const round2 = (n) => { const f = Math.pow(10, MZ_DEC); return Math.round((parseFloat(n) + Number.EPSILON) * f) / f; };
            const remainingStmtAmount = round2(statementBox.dataset.amount);
            const glDataJson          = e.dataTransfer.getData('text/plain');
            if (!glDataJson) { alert('No GL data found'); return; }

            try {
                const glData    = JSON.parse(glDataJson);
                glData.amount   = round2(glData.amount);
                const maxAmount = round2(Math.min(glData.amount, remainingStmtAmount));
                if (maxAmount <= 0) { alert('No remaining amount to match'); return; }

                const matchAmount = prompt(
                    `Enter amount to match with GL #${glData.id}\n` +
                    `GL Available: ${glData.amount.toFixed(MZ_DEC)}\n` +
                    `Statement Remaining: ${remainingStmtAmount.toFixed(MZ_DEC)}\n` +
                    `Max Allowed: ${maxAmount.toFixed(MZ_DEC)}`,
                    maxAmount.toFixed(MZ_DEC)
                );

                if (matchAmount && !isNaN(matchAmount) && parseFloat(matchAmount) > 0) {
                    const amount = round2(matchAmount);
                    if (amount <= remainingStmtAmount && amount <= glData.amount) {
                        const btn = this;
                        btn.disabled  = true;
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Matching...';

                        fetch('{{ route("reconciliation.match.ajax") }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                            body: JSON.stringify({ statement_id: statementId, gl_id: glData.id, amount })
                        })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                showNotification('Transaction matched successfully', 'success');
                                setTimeout(() => reloadScrollingTo(statementId), 1000);
                            } else {
                                btn.disabled  = false;
                                btn.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> Drag GL entries here to match';
                                alert('Error: ' + (data.error || 'Unknown error'));
                            }
                        })
                        .catch(() => {
                            btn.disabled  = false;
                            btn.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> Drag GL entries here to match';
                            alert('Error matching transaction');
                        });
                    } else {
                        alert(`Amount exceeds remaining balance. Max allowed: ${maxAmount.toFixed(MZ_DEC)}`);
                    }
                }
            } catch (err) {
                console.error('Drag data error:', err);
                alert('Error processing drag and drop');
            }
        }

        // ── Accept single suggestion ─────────────────────────────────────────
        document.addEventListener('click', function (e) {
            const target = e.target.closest('.accept-suggestion');
            if (!target) return;
            e.preventDefault();

            const statementId = target.dataset.statementId;
            const glId        = target.dataset.glId;
            const amount      = target.dataset.amount;
            if (!statementId || !glId || !amount) { alert('Error: Missing required data'); return; }

            if (confirm('Accept this suggested match?')) {
                target.disabled  = true;
                target.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

                fetch('{{ route("reconciliation.match.ajax") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ statement_id: statementId, gl_id: glId, amount: parseFloat(amount) })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Match accepted successfully', 'success');
                        setTimeout(() => reloadScrollingTo(target.dataset.statementId), 1000);
                    } else {
                        target.disabled  = false;
                        target.innerHTML = '<i class="fas fa-check"></i>';
                        alert('Error: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(() => {
                    target.disabled  = false;
                    target.innerHTML = '<i class="fas fa-check"></i>';
                    alert('Error matching transaction');
                });
            }
        });

        // ── Accept all suggestions ───────────────────────────────────────────
        document.addEventListener('click', function (e) {
            const target = e.target.closest('.accept-all-suggestions');
            if (!target) return;
            e.preventDefault();

            const container   = target.closest('.mt-3');
            const suggestions = container ? container.querySelectorAll('.accept-suggestion') : [];
            if (suggestions.length === 0) { alert('No suggestions to accept'); return; }

            if (confirm(`Accept all ${suggestions.length} suggested matches?`)) {
                target.disabled  = true;
                target.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

                let completed = 0, errors = 0;
                const total   = suggestions.length;

                suggestions.forEach((btn, index) => {
                    setTimeout(() => {
                        fetch('{{ route("reconciliation.match.ajax") }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                            body: JSON.stringify({
                                statement_id: btn.dataset.statementId,
                                gl_id:        btn.dataset.glId,
                                amount:       parseFloat(btn.dataset.amount)
                            })
                        })
                        .then(r => r.json())
                        .then(data => {
                            completed++;
                            if (!data.success) errors++;
                            if (completed === total) {
                                if (errors === 0) {
                                    showNotification('All matches accepted successfully', 'success');
                                } else {
                                    showNotification(`${completed - errors} accepted, ${errors} failed`, 'warning');
                                }
                                const _stmtId = target.closest('.statement-box')?.dataset.id;
                                setTimeout(() => reloadScrollingTo(_stmtId), 1000);
                            }
                        })
                        .catch(() => {
                            errors++; completed++;
                            if (completed === total) {
                                showNotification(`${completed - errors} accepted, ${errors} failed`, 'warning');
                                const _stmtId2 = target.closest('.statement-box')?.dataset.id;
                                setTimeout(() => reloadScrollingTo(_stmtId2), 1500);
                            }
                        });
                    }, index * 300);
                });
            }
        });

        // ── Unmatch ──────────────────────────────────────────────────────────
        document.addEventListener('click', function (e) {
            const target = e.target.closest('.unmatch-btn');
            if (!target) return;
            e.preventDefault();

            const matchId = target.dataset.matchId;
            if (!matchId) { alert('Error: Missing match ID'); return; }

            if (confirm('Are you sure you want to unmatch this transaction?')) {
                target.disabled  = true;
                target.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

                fetch('{{ route("reconciliation.unmatch.ajax") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ match_id: matchId })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Transaction unmatched successfully', 'success');
                        const _unmatchStmt = target.closest('.statement-box')?.dataset.id;
                        setTimeout(() => reloadScrollingTo(_unmatchStmt), 1000);
                    } else {
                        target.disabled  = false;
                        target.innerHTML = '×';
                        alert('Error: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(() => {
                    target.disabled  = false;
                    target.innerHTML = '×';
                    alert('Error unmatching transaction');
                });
            }
        });

        // ── Cheque return ────────────────────────────────────────────────────
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.mark-bank-only');
            if (!btn) return;
            e.preventDefault();

            if (!confirm('Mark this as cheque return (Bank only entry)?')) return;

            fetch('{{ route("reconciliation.bank.only") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ statement_id: btn.dataset.id })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) { alert('Marked as cheque return'); reloadScrollingTo(btn.dataset.id); }
                else              { alert(data.error || 'Error'); }
            })
            .catch(() => alert('Something went wrong'));
        });

        // ── Find Suggestions (re-run auto-match for a single unmatched line) ──
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.find-suggestions');
            if (!btn) return;
            e.preventDefault();

            const origHtml  = btn.innerHTML;
            const stmtId    = btn.dataset.id;
            btn.disabled    = true;
            btn.innerHTML   = '<i class="fas fa-spinner fa-spin"></i> Searching...';

            fetch('{{ route("reconciliation.resuggest") }}', {
                method:  'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body:    JSON.stringify({ statement_id: stmtId })
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    btn.disabled  = false;
                    btn.innerHTML = origHtml;
                    alert(data.error || 'Error finding suggestions');
                    return;
                }

                if (data.found === 0) {
                    btn.disabled  = false;
                    btn.innerHTML = origHtml;
                    showNotification('No matching GL entries found for this line.', 'warning');
                    return;
                }

                // ── Inject suggestion block in-place — no page reload ──────
                const card = document.querySelector(`.statement-box[data-id="${stmtId}"]`);
                if (!card) { reloadScrollingTo(stmtId); return; }

                // Remove any existing suggestion block
                card.querySelector('.resuggest-block')?.remove();

                // Build suggestion HTML from returned data
                const suggestions = data.suggestions || [];
                let rows = '';
                suggestions.forEach(s => {
                    const chqBadge = s.chq_display
                        ? `<span class="badge ml-1" style="background-color:#6f42c1;color:white;font-size:10px;">Chq# ${s.chq_display}</span>`
                        : '';
                    const confBadge = s.confidence === 'high'
                        ? `<span class="badge badge-success mr-1">High Confidence</span>`
                        : `<span class="badge badge-warning mr-1">Suggested</span>`;
                    const typeBadge = `<span class="badge badge-danger mr-1" style="font-size:10px;">${s.type}</span>`;

                    rows += `
                        <div class="suggestion-item p-2 mb-2 d-flex justify-content-between align-items-center">
                            <div style="flex:1;">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <small><strong>${s.date}</strong></small>
                                        ${s.reference_no ? `<span class="badge badge-secondary ml-1" style="font-size:10px;">Doc No: ${s.reference_no}</span>` : ''}
                                        ${chqBadge}
                                    </div>
                                    <small class="text-primary font-weight-bold">${parseFloat(s.matched_amount).toLocaleString('en-US', {minimumFractionDigits:MZ_DEC, maximumFractionDigits:MZ_DEC})}</small>
                                </div>
                                <small class="text-muted d-block">${s.description}</small>
                                <div class="mt-1 d-flex align-items-center flex-wrap">
                                    ${confBadge}${typeBadge}
                                    <small class="text-muted">Available: <strong>${parseFloat(s.remaining).toLocaleString('en-US', {minimumFractionDigits:MZ_DEC, maximumFractionDigits:MZ_DEC})}</strong></small>
                                </div>
                            </div>
                            <button class="btn btn-sm btn-success ml-2 accept-suggestion"
                                    data-statement-id="${stmtId}"
                                    data-gl-id="${s.gl_id}"
                                    data-amount="${s.matched_amount}"
                                    title="Accept this match">
                                <i class="fas fa-check"></i>
                            </button>
                        </div>`;
                });

                const acceptAllBtn = suggestions.length > 1
                    ? `<button class="btn btn-sm btn-outline-success accept-all-suggestions" data-statement-id="${stmtId}">Accept All</button>`
                    : '';

                const block = document.createElement('div');
                block.className = 'mt-3 p-2 resuggest-block';
                block.style.cssText = 'background-color:#e8f5e9;border-left:3px solid #4caf50;';
                block.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-success font-weight-bold">
                            <i class="fas fa-lightbulb"></i> Suggested Matches (${suggestions.length})
                        </small>
                        ${acceptAllBtn}
                    </div>
                    ${rows}`;

                // Insert before the drag-drop zone
                const dropZone = card.querySelector('.drop-zone, [ondragover], .card-body > div:last-child');
                const cardBody = card.querySelector('.card-body');
                // Find the hr separator and insert after it
                const hrs = cardBody ? cardBody.querySelectorAll('hr') : [];
                const insertAfter = hrs.length > 0 ? hrs[hrs.length - 1] : null;
                if (insertAfter) {
                    insertAfter.after(block);
                } else if (cardBody) {
                    cardBody.appendChild(block);
                }

                // Hide the Find Suggestions button now that we have suggestions
                btn.closest('div').style.display = 'none';

                // Update the status badge on the card from Unmatched → Needs Review
                const statusBadge = card.querySelector('.badge.bg-danger, .badge-danger.match-status, span[class*="badge"]');
                card.dataset.status = 'needs_review';

                showNotification(`Found ${suggestions.length} suggestion${suggestions.length > 1 ? 's' : ''}!`, 'success');
            })
            .catch(() => {
                btn.disabled  = false;
                btn.innerHTML = origHtml;
                alert('Something went wrong');
            });
        });

        // ── Statement filter ─────────────────────────────────────────────────
        function filterItems() {
            const searchInput  = document.getElementById('searchInput');
            const filterStatus = document.getElementById('filterStatus');
            const filterType   = document.getElementById('filterType');

            const term        = searchInput  ? searchInput.value.toLowerCase().replace(/,/g, '').trim() : '';
            const statusValue = filterStatus ? filterStatus.value : '';
            const typeValue   = filterType   ? filterType.value   : '';

            let visible = 0;
            document.querySelectorAll('.statement-box').forEach(box => {
                let show = true;
                if (term) {
                    const allText = box.textContent.toLowerCase().replace(/,/g, '');
                    if (!allText.includes(term)) show = false;
                }
                if (show && statusValue && box.dataset.status !== statusValue) show = false;
                if (show && typeValue   && box.dataset.type   !== typeValue)   show = false;

                box.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            let msg = document.getElementById('no-results-message');
            if (!msg) {
                msg = document.createElement('div');
                msg.id        = 'no-results-message';
                msg.className = 'alert alert-info mt-3';
                msg.innerHTML = '<i class="fas fa-info-circle"></i> No matching statements found';
                document.getElementById('statement-list')?.appendChild(msg);
            }
            msg.style.display = (visible === 0 && document.querySelectorAll('.statement-box').length > 0) ? '' : 'none';
        }

        // ── Notification helper ──────────────────────────────────────────────
        function showNotification(message, type) {
            document.querySelectorAll('.custom-notification').forEach(n => n.remove());
            const n = document.createElement('div');
            n.className  = `alert alert-${type} alert-dismissible fade show custom-notification position-fixed`;
            n.style.cssText = 'top:20px;right:20px;z-index:9999;min-width:300px;';
            n.innerHTML  = `${message}<button type="button" class="btn-close" onclick="this.parentElement.remove()">×</button>`;
            document.body.appendChild(n);
            setTimeout(() => { n.style.transition = 'opacity 0.5s'; n.style.opacity = '0'; setTimeout(() => n.remove(), 500); }, 3000);
        }

        // ── COMPOSITE MATCH LOGIC ────────────────────────────────────────────
        //
        // compositeState[statementId] = { glIds: [], net: 0, labels: [] }
        //
        // When a GL checkbox is ticked, its net contribution (+DR or -CR) is
        // added to every composite panel.  The "Confirm" button enables only
        // when the absolute net matches that panel's statement remaining amount
        // (within a 0.01 tolerance).
        //

        const compositeState = {};

        document.addEventListener('change', function (e) {
            const cb = e.target.closest('.gl-composite-checkbox');
            if (!cb) return;

            const glId      = cb.dataset.glId;
            const remaining = parseFloat(cb.dataset.remaining);
            const type      = cb.dataset.type;        // 'debit' | 'credit'
            const label     = cb.dataset.label;
            // DR entries add to the net; CR entries subtract
            const netValue  = type === 'debit' ? remaining : -remaining;

            // Visually highlight the GL card
            const glCard = cb.closest('.gl-item');
            if (glCard) glCard.classList.toggle('composite-selected', cb.checked);

            // Update every visible composite panel
            document.querySelectorAll('.composite-match-btn').forEach(btn => {
                const stmtId     = btn.dataset.statementId;
                const stmtAmount = parseFloat(btn.dataset.statementAmount);

                if (!compositeState[stmtId]) {
                    compositeState[stmtId] = { glIds: [], net: 0, labels: [] };
                }
                const state = compositeState[stmtId];

                if (cb.checked) {
                    if (!state.glIds.includes(glId)) {
                        state.glIds.push(glId);
                        state.net    = +(state.net + netValue).toFixed(4);
                        state.labels.push({ id: glId, text: label });
                    }
                } else {
                    state.glIds  = state.glIds.filter(id => id !== glId);
                    state.net    = +(state.net - netValue).toFixed(4);
                    state.labels = state.labels.filter(l => l.id !== glId);
                }

                // Refresh tags display
                const tagsEl = document.getElementById(`composite-tags-${stmtId}`);
                if (tagsEl) {
                    tagsEl.innerHTML = state.labels.length
                        ? state.labels.map(l =>
                            `<span class="badge badge-composite mr-1 mb-1">${l.text}</span>`
                          ).join('')
                        : '<span class="text-muted" style="font-size:11px;">No GL entries selected yet</span>';
                }

                // Refresh net display
                const netEl = document.getElementById(`composite-net-${stmtId}`);
                if (netEl) netEl.textContent = Math.abs(state.net).toFixed(MZ_DEC);

                // Enable confirm only when net matches statement remaining ±0.01
                btn.disabled = Math.abs(Math.abs(state.net) - stmtAmount) > 0.01;
            });
        });

        // Confirm composite match
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.composite-match-btn');
            if (!btn || btn.disabled) return;

            const stmtId = btn.dataset.statementId;
            const state  = compositeState[stmtId];
            if (!state || state.glIds.length === 0) return;

            if (!confirm(
                `Match ${state.glIds.length} GL entr${state.glIds.length > 1 ? 'ies' : 'y'} ` +
                `(net ${Math.abs(state.net).toFixed(MZ_DEC)}) to this statement line?`
            )) return;

            btn.disabled  = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';

            fetch('{{ route("reconciliation.match.ajax") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({
                    statement_id: stmtId,
                    gl_ids:       state.glIds,
                    amount:       Math.abs(state.net)
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showNotification('Composite match saved successfully', 'success');
                    setTimeout(() => reloadScrollingTo(stmtId), 900);
                } else {
                    btn.disabled  = false;
                    btn.innerHTML = '<i class="fas fa-check-double"></i> Confirm composite';
                    alert('Error: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(() => {
                btn.disabled  = false;
                btn.innerHTML = '<i class="fas fa-check-double"></i> Confirm composite';
                alert('Network error — please try again');
            });
        });

        // Clear composite selection for a specific statement panel
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.composite-clear-btn');
            if (!btn) return;

            const stmtId = btn.dataset.statementId;
            compositeState[stmtId] = { glIds: [], net: 0, labels: [] };

            // Uncheck all GL checkboxes and remove highlight
            document.querySelectorAll('.gl-composite-checkbox').forEach(cb => {
                cb.checked = false;
                const glCard = cb.closest('.gl-item');
                if (glCard) glCard.classList.remove('composite-selected');
            });

            const tagsEl = document.getElementById(`composite-tags-${stmtId}`);
            if (tagsEl) tagsEl.innerHTML = '<span class="text-muted" style="font-size:11px;">No GL entries selected yet</span>';

            const netEl = document.getElementById(`composite-net-${stmtId}`);
            if (netEl) netEl.textContent = '0.00';

            document.querySelectorAll(`.composite-match-btn[data-statement-id="${stmtId}"]`)
                .forEach(b => b.disabled = true);
        });

        // ── GL date-range filter ────────────────────────────────────────────
        // Each .gl-item carries data-date="YYYY-MM-DD". When "range" is chosen
        // only entries within SESSION_FROM-30d … SESSION_TO+30d are shown.
        function applyGlDateFilter() {
            const mode = document.getElementById('glDateFilter')?.value ?? 'all';
            let fromBound = null, toBound = null;

            if (mode === 'range') {
                const pad = 30 * 24 * 60 * 60 * 1000; // 30 days in ms
                fromBound = new Date(new Date(SESSION_FROM).getTime() - pad);
                toBound   = new Date(new Date(SESSION_TO).getTime()   + pad);
            }

            let visible = 0;
            document.querySelectorAll('.gl-item').forEach(item => {
                if (item.style.display === 'none' && mode === 'all') {
                    // already hidden by text search — leave it; handled below
                }
                const d = new Date(item.dataset.date);
                const inRange = !fromBound || (d >= fromBound && d <= toBound);
                // Respect text search as well
                const glSearch = document.getElementById('glSearchInput')?.value?.toLowerCase().trim() ?? '';
                const textOk   = !glSearch || item.textContent.toLowerCase().includes(glSearch);
                const show     = inRange && textOk;
                item.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            const badge = document.getElementById('gl-count-badge');
            if (badge) badge.textContent = visible + ' entries';
        }

        const glDateFilterEl = document.getElementById('glDateFilter');
        if (glDateFilterEl) glDateFilterEl.addEventListener('change', applyGlDateFilter);

        // ── Scroll-preserving reload helper ─────────────────────────────────
        // After any successful match we want to scroll back to the same
        // statement card rather than jump to the top on a full reload.
        // We store the card's data-id in sessionStorage before reloading.
        function reloadScrollingTo(statementId) {
            if (statementId) sessionStorage.setItem('recon_scroll_to', statementId);
            location.reload();
        }

        // On page load, if we saved a scroll target, jump to it
        (function restoreScroll() {
            const target = sessionStorage.getItem('recon_scroll_to');
            if (!target) return;
            sessionStorage.removeItem('recon_scroll_to');
            const card = document.querySelector(`.statement-box[data-id="${target}"]`);
            if (card) {
                card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                // Brief highlight so the user's eye lands on the right card
                card.style.transition = 'box-shadow 0.4s';
                card.style.boxShadow  = '0 0 0 3px #6f42c1';
                setTimeout(() => card.style.boxShadow = '', 1500);
            }
        })();

        // Boot — init then immediately apply the default "Unmatched" filter
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () { init(); filterItems(); applyGlDateFilter(); });
        } else {
            init();
            filterItems();
            applyGlDateFilter();
        }

    })();
    </script>
@endsection
