@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $rowsC = collect($rows);
    $pendingRows = $rowsC->where('current_state', 'pending');
    $overdue = $pendingRows->filter(fn ($r) => $r['cheque_date'] && $r['cheque_date'] < now()->toDateString());
    $stateTabs = ['' => 'All', 'pending' => 'Pending', 'cleared' => 'Cleared', 'bounced' => 'Bounced', 'returned' => 'Returned'];
    $dirTabs = ['' => 'All directions', 'Receipt' => 'Receipts', 'Payment' => 'Payments'];
    $sortLink = function ($column, $label) use ($sort, $sortDir) {
        $nextDir = ($sort === $column && $sortDir === 'asc') ? 'desc' : 'asc';
        $url = route('pdc.index', array_merge(request()->query(), ['sort' => $column, 'sort_dir' => $nextDir]));
        $isActive = $sort === $column;
        $arrow = $isActive ? ($sortDir === 'asc' ? '↑' : '↓') : '↕';
        return '<a href="' . e($url) . '" class="pd-sort' . ($isActive ? ' on' : '') . '">' . e($label) . '<span>' . $arrow . '</span></a>';
    };
@endphp
<style>
  .mz-kpi.bad b { color:var(--bad); }
  .pd-bar { display:flex; flex-wrap:wrap; gap:6px 14px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .pd-chips { display:inline-flex; gap:4px; flex-wrap:wrap; }
  .pd-chip { height:30px; padding:0 12px; border-radius:999px; border:1px solid #e3e7ef; background:#fff; font-size:.76rem; font-weight:600; color:#475569 !important; display:inline-flex; align-items:center; }
  .pd-chip:hover { border-color:#c9cdf8; color:var(--accent) !important; }
  .pd-chip.on { background:var(--accent); border-color:var(--accent); color:#fff !important; }
  .pd-sep { width:1px; height:22px; background:var(--line); }
  .pd-form { display:grid; grid-template-columns:repeat(auto-fill, minmax(170px, 1fr)); gap:10px 12px; padding:12px 14px; border-bottom:1px solid var(--line); align-items:end; }
  .pd-form label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:4px; }
  .pd-fc { width:100%; height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.84rem; background:#fff; color:var(--ink); }
  .pd-fc:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); outline:none; }
  .pd-go { display:flex; gap:6px; }
  .pd-go .mz-btn { height:36px; padding:0 14px; }
  .pd-go .pri { background:var(--accent); border-color:var(--accent); color:#fff !important; }
  .pd-hint { padding:8px 14px; font-size:.76rem; color:var(--muted); background:#fafbff; border-bottom:1px solid var(--line); }
  .pd-hint a { color:var(--accent); font-weight:600; }

  .pd-sort { color:inherit !important; white-space:nowrap; } .pd-sort span { margin-left:4px; opacity:.4; font-size:.7rem; }
  .pd-sort:hover, .pd-sort.on { color:var(--accent) !important; } .pd-sort.on span { opacity:1; }
  .pd-tbl td { vertical-align:middle; }
  .pd-ref { border:0; background:none; padding:0; color:var(--accent); font-weight:700; cursor:pointer; font-size:inherit; }
  .pd-ref:hover { text-decoration:underline; }
  .mz .pd-tbl td.pd-party { white-space:normal !important; overflow-wrap:anywhere; min-width:180px; max-width:260px; line-height:1.3; }
  .mz .pd-tbl td { overflow:hidden; }
  /* (2026-12-02) Mobiz colours (were blue / pink / purple) */
  .pill.d-Receipt { background:#eef0ff; color:#3730a3; } .pill.d-Payment { background:var(--mz-neutral-soft); color:var(--mz-neutral); }
  .pill.s-pending { background:var(--mz-info-soft); color:var(--mz-info); } .pill.s-cleared { background:var(--good-soft); color:var(--good); }
  .pill.s-bounced { background:var(--bad-soft); color:var(--bad); } .pill.s-returned { background:var(--mz-neutral-soft); color:var(--mz-neutral); }
  .pill.s-reversed { background:var(--amber-soft); color:var(--amber); }
  .pd-late { color:var(--bad); font-weight:600; }
  .pd-act { display:inline-flex; flex-wrap:wrap; gap:4px; justify-content:flex-end; }
  .pd-act .mz-btn { height:26px; font-size:.72rem; }
  .pd-act .ok { color:var(--good) !important; border-color:#bfe6d3; } .pd-act .ok:hover { background:var(--good-soft); }
  .pd-act .warn { color:var(--amber) !important; border-color:#f3dfb5; } .pd-act .warn:hover { background:var(--amber-soft); }
  .pd-act .bad { color:var(--bad) !important; border-color:#f3d3d3; } .pd-act .bad:hover { background:var(--bad-soft); }

  /* modals (outside .mz: explicit colours) */
  .pd-md .modal-content { border:0; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(30,27,58,.45); }
  .pd-md .modal-header { background:linear-gradient(135deg,#3730a3,#4f46e5); color:#fff; border:0; padding:13px 18px; }
  .pd-md .modal-title { color:#fff; font-weight:700; font-size:1rem; }
  .pd-md .btn-close { filter:invert(1) grayscale(1) brightness(2); opacity:.85; }
  .pd-md .modal-body { padding:16px 18px; font-size:.86rem; }
  .pd-md .modal-body label { font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin:4px 0 4px; display:block; }
  .pd-md .form-control { height:38px; border:1px solid #e3e7ef; border-radius:9px; font-size:.86rem; }
  .pd-md .form-control:focus { border-color:#4f46e5; box-shadow:var(--mz-focus-ring); }
  .pd-md input[type=number]::-webkit-outer-spin-button, .pd-md input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .pd-md input[type=number] { -moz-appearance:textfield; }
  .pd-md .modal-footer { border-top:1px solid #eef0f4; padding:10px 18px; }
  .pd-md .modal-footer .btn { border-radius:9px; font-weight:600; font-size:.84rem; height:36px; padding:0 16px; }
  .pd-mt { width:100%; border-collapse:collapse; font-size:.82rem; }
  .pd-mt th { background:#f7f8fb; color:#8a93a3; font-size:var(--mz-th-size); font-weight:700; letter-spacing:.05em; text-transform:uppercase; padding:8px 10px; border-bottom:1px solid #eceef3; text-align:left; white-space:nowrap; }
  .pd-mt td { padding:8px 10px; border-bottom:1px solid #f1f2f6; vertical-align:middle; }
  .pd-mt .n { text-align:right; font-variant-numeric:tabular-nums; }
  .pd-mt tfoot td { font-weight:700; background:#fafbff; border-bottom:0; }
  .pd-mt a.pd-doc { color:#4f46e5; font-weight:700; display:inline-flex; align-items:center; gap:4px; }
  .pd-mt a.pd-doc:hover { text-decoration:underline; }
  .pd-mt .pd-kind { display:block; font-size:.7rem; color:#8a93a3; }
  .pd-mt .pd-empty { text-align:center; color:#8a93a3; padding:18px; }
  .pd-mt .pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:.7rem; font-weight:700; }
  .pd-md .pd-note { font-size:.78rem; color:#6b7385; margin-bottom:10px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>PDC list</h1>
          <p>Post-dated cheques received and issued · clear, bounce, return or cancel the clearing</p>
        </div>
        <div class="mz-right">
          @include('partials.back-link', ['url' => route('pdc.dashboard')])
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('info'))<div class="mz-alert">{{ session('info') }}</div>@endif

      @if(($totals['count'] ?? 0) > 0)
        <div class="mz-kpis">
          @if($totals['receipt_count'])
            <div class="mz-kpi"><span>Receipts</span><b>{{ $m($totals['receipt_amount']) }}</b><small>{{ $totals['receipt_count'] }} cheque{{ $totals['receipt_count'] == 1 ? '' : 's' }} received</small></div>
          @endif
          @if($totals['payment_count'])
            <div class="mz-kpi"><span>Payments</span><b>{{ $m($totals['payment_amount']) }}</b><small>{{ $totals['payment_count'] }} cheque{{ $totals['payment_count'] == 1 ? '' : 's' }} issued</small></div>
          @endif
          @if($pendingRows->count())
            <div class="mz-kpi amber"><span>Pending</span><b>{{ $pendingRows->count() }}</b><small>{{ $m($pendingRows->sum('amount')) }} not yet cleared</small></div>
          @endif
          @if($overdue->count())
            <div class="mz-kpi bad"><span>Past cheque date</span><b>{{ $overdue->count() }}</b><small>{{ $m($overdue->sum('amount')) }} still pending</small></div>
          @endif
        </div>
      @endif

      <div class="mz-card" style="overflow:hidden">
        <div class="pd-bar">
          <span class="pd-chips">
            @foreach($stateTabs as $value => $label)
              <a href="{{ route('pdc.index', array_merge(request()->query(), ['state' => $value ?: null])) }}" class="pd-chip {{ (request('state') ?? '') === $value ? 'on' : '' }}">{{ $label }}</a>
            @endforeach
          </span>
          <span class="pd-sep"></span>
          <span class="pd-chips">
            @foreach($dirTabs as $value => $label)
              <a href="{{ route('pdc.index', array_merge(request()->query(), ['direction' => $value ?: null])) }}" class="pd-chip {{ (request('direction') ?? '') === $value ? 'on' : '' }}">{{ $label }}</a>
            @endforeach
          </span>
        </div>

        <form method="GET" action="{{ route('pdc.index') }}" class="pd-form">
          <input type="hidden" name="state" value="{{ request('state') }}">
          <input type="hidden" name="direction" value="{{ request('direction') }}">
          <input type="hidden" name="sort" value="{{ $sort }}">
          <input type="hidden" name="sort_dir" value="{{ $sortDir }}">
          <input type="hidden" name="due" value="{{ request('due') }}">
          <div><label>Doc / cheque no / party</label><input type="text" name="doc_search" class="pd-fc" placeholder="Doc no, cheque no, clear no or party" value="{{ request('doc_search') }}"></div>
          <div><label>From date</label><input type="date" name="from_date" class="pd-fc" value="{{ $from_date }}"></div>
          <div><label>To date</label><input type="date" name="to_date" class="pd-fc" value="{{ $to_date }}"></div>
          <div><label>Date type</label>
            <select name="date_type" class="pd-fc">
              <option value="document" {{ $dateType == 'document' ? 'selected' : '' }}>Document date</option>
              <option value="cheque" {{ $dateType == 'cheque' ? 'selected' : '' }}>Cheque date</option>
            </select>
          </div>
          <div><label>Bank</label>
            <select name="bank_id" class="pd-fc">
              <option value="">All banks</option>
              @foreach($bankMaster as $bank)
                <option value="{{ $bank->id }}" {{ $bankId == $bank->id ? 'selected' : '' }}>{{ $bank->bank_name }}</option>
              @endforeach
            </select>
          </div>
          <div class="pd-go">
            <button type="submit" class="mz-btn pri"><i class="mdi mdi-magnify"></i> Search</button>
            @if($from_date || $to_date || request('doc_search') || $bankId)
              <a href="{{ route('pdc.index', ['state' => request('state'), 'direction' => request('direction'), 'sort' => $sort, 'sort_dir' => $sortDir]) }}" class="mz-btn">Clear</a>
            @endif
          </div>
        </form>

        @if(request('doc_search'))
          <div class="pd-hint">Showing every document whose doc no, cheque no, clear no or party matches "{{ request('doc_search') }}" · state, direction, date and bank filters are ignored while searching.</div>
        @elseif(request('due') === 'overdue')
          <div class="pd-hint">Only cheques whose cheque date has passed. <a href="{{ route('pdc.index', array_merge(request()->query(), ['due' => null])) }}">Show all</a></div>
        @elseif(request('due') === 'week')
          <div class="pd-hint">Only cheques due today through the next 7 days. <a href="{{ route('pdc.index', array_merge(request()->query(), ['due' => null])) }}">Show all</a></div>
        @endif

        <div class="mz-scroll">
          <table class="mz-tbl pd-tbl">
            <thead>
              <tr>
                <th>{!! $sortLink('payment_type', 'Direction') !!}</th>
                <th>{!! $sortLink('document_date', 'Doc date') !!}</th>
                <th>{!! $sortLink('reference_no', 'Reference') !!}</th>
                <th>Party</th>
                <th>{!! $sortLink('cheque_no', 'Cheque no') !!}</th>
                <th>{!! $sortLink('cheque_date', 'Cheque date') !!}</th>
                <th class="n">{!! $sortLink('amount', 'Amount') !!}</th>
                <th>{!! $sortLink('current_state', 'State') !!}</th>
                <th>{!! $sortLink('invoice_no', 'Clear no') !!}</th>
                <th class="n">{!! $sortLink('attempt_no', 'Try') !!}</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse($rows as $row)
                @php $late = $row['current_state'] === 'pending' && $row['cheque_date'] && $row['cheque_date'] < now()->toDateString(); @endphp
                <tr>
                  <td><span class="pill d-{{ $row['direction'] }}">{{ $row['direction'] }}</span></td>
                  <td>{{ sys_date($row['document_date']) }}</td>
                  <td><button type="button" class="pd-ref" data-alloc="{{ $row['id'] }}" data-no="{{ $row['reference_no'] }}" title="Invoices this cheque paid">{{ $row['reference_no'] }}</button></td>
                  <td class="pd-party">{{ $row['party'] }}</td>
                  <td>{{ $row['cheque_no'] }}</td>
                  <td><span class="{{ $late ? 'pd-late' : '' }}" title="{{ $late ? 'Cheque date has passed' : '' }}">{{ $row['cheque_date'] ? sys_date($row['cheque_date']) : '' }}</span></td>
                  <td class="n"><b>{{ $m($row['amount']) }}</b></td>
                  <td><span class="pill s-{{ $row['current_state'] }}">{{ ucfirst($row['current_state']) }}</span></td>
                  <td>
                    @if($row['current_state'] === 'cleared' && $row['invoice_no'])
                      {{ $row['invoice_no'] }}@if($row['cleared_on'])<span class="mz-note">{{ sys_date($row['cleared_on']) }}</span>@endif
                    @endif
                  </td>
                  <td class="n">{{ $row['attempt_no'] }}</td>
                  <td>
                    <span class="pd-act">
                      @if(in_array($row['current_state'], ['pending', 'bounced']))
                        <button type="button" class="mz-btn ok" data-clear="{{ $row['id'] }}" data-min="{{ $row['cheque_date'] }}"><i class="mdi mdi-check"></i> Clear</button>
                        <button type="button" class="mz-btn warn" data-return="{{ $row['id'] }}">Return</button>
                        <button type="button" class="mz-btn" data-chqdate="{{ $row['id'] }}" data-date="{{ $row['cheque_date'] }}" data-no="{{ $row['cheque_no'] }}" title="Change cheque date"><i class="mdi mdi-calendar-edit"></i> Date</button>
                      @endif
                      @if($row['current_state'] === 'cleared')
                        <button type="button" class="mz-btn bad" data-bounce="{{ $row['id'] }}" data-min="{{ $row['cleared_on'] }}">Mark bounced</button>
                        <button type="button" class="mz-btn" data-reverse="{{ $row['id'] }}">Cancel</button>
                      @endif
                      @if($row['history_available'])
                        <button type="button" class="mz-btn" data-history="{{ $row['id'] }}" title="History"><i class="mdi mdi-history"></i></button>
                      @endif
                    </span>
                  </td>
                </tr>
              @empty
                <tr><td colspan="11" class="mz-empty">No PDCs match this filter.</td></tr>
              @endforelse
            </tbody>
            @if(($totals['count'] ?? 0) > 0)
              <tfoot>
                @foreach([['Receipt', 'Receipts'], ['Payment', 'Payments']] as [$dirKey, $dirLabel])
                  @php $n = $totals[strtolower($dirKey) . '_count']; @endphp
                  @if($n > 0)
                    <tr>
                      <td colspan="6">Total {{ strtolower($dirLabel) }} · {{ $n }} cheque{{ $n == 1 ? '' : 's' }}</td>
                      <td class="n">{{ $m($totals[strtolower($dirKey) . '_amount']) }}</td>
                      <td colspan="4"></td>
                    </tr>
                  @endif
                @endforeach
              </tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- (2026-11-17) CHANGE CHEQUE DATE (before clearing) --}}
<div class="modal fade pd-md" id="chqDateModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" id="chqDateForm" class="modal-content">
      @csrf
      <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
      <div class="modal-header"><h5 class="modal-title">Change cheque date <span id="chqDateNo" style="font-weight:600;opacity:.8"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          <div><label>Current date</label><input type="text" id="chqDateOld" class="form-control" readonly></div>
          <div><label>New cheque date</label><input type="date" name="cheque_date" id="chqDateNew" class="form-control" required></div>
        </div>
        <label style="margin-top:12px">Reason</label>
        <input type="text" name="reason" class="form-control" maxlength="200" required placeholder="e.g. customer asked to deposit on the new date">
        <div class="pd-note" style="margin:8px 0 0">The cheque and its receipt / payment voucher get the new date (no accounting entry). The old date is kept in the cheque's history.</div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Save new date</button></div>
    </form>
  </div>
</div>

{{-- CLEAR --}}
<div class="modal fade pd-md" id="clearModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" id="clearForm" class="modal-content">
      @csrf
      @method('PUT')
      <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
      <div class="modal-header"><h5 class="modal-title">Clear / redeposit cheque</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <label>Cleared on</label>
        <input type="date" name="cleared_on" id="clear_cleared_on" class="form-control" max="{{ date('Y-m-d') }}" required>
        <div class="pd-note" style="margin:8px 0 0">Not before the cheque date, or before the last bounce date for a redeposit. If the cheque date was changed, change it first with the Date button.</div>
        {{-- (2026-11-17) a post-dated cheque cannot be cleared before its date: say so instead of showing a calendar with every day greyed out --}}
        <div id="clearEarly" style="display:none;margin-top:10px;padding:10px 12px;border-radius:9px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;font-size:.82rem;font-weight:600"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-success">Confirm cleared</button></div>
    </form>
  </div>
</div>

{{-- BOUNCE --}}
<div class="modal fade pd-md" id="bounceModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" id="bounceForm" class="modal-content">
      @csrf
      <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
      <div class="modal-header"><h5 class="modal-title">Mark cheque bounced</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <label>Bounce date</label>
        <input type="date" name="bounce_date" id="bounce_date" class="form-control mb-2" max="{{ date('Y-m-d') }}" required>
        <label>Reason</label>
        <input type="text" name="bounce_reason" class="form-control mb-2" placeholder="e.g. Insufficient funds" required>
        <label>Bank charges (if any)</label>
        <input type="number" step="0.01" min="0" name="bounce_charges" class="form-control" style="text-align:right">
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-danger">Confirm bounced</button></div>
    </form>
  </div>
</div>

{{-- RETURN --}}
<div class="modal fade pd-md" id="returnModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" id="returnForm" class="modal-content">
      @csrf
      <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
      <div class="modal-header"><h5 class="modal-title">Return cheque</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="pd-note">The original document is kept. A new voucher reopens the balance, so the statement shows both "cheque collected" and "cheque returned".</div>
        <label>Return date</label>
        <input type="date" name="return_date" class="form-control mb-2" max="{{ date('Y-m-d') }}" required>
        <label>Reason</label>
        <input type="text" name="return_reason" class="form-control" placeholder="e.g. Customer agreed to settle in cash" required>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-warning">Confirm return</button></div>
    </form>
  </div>
</div>

{{-- CANCEL CLEARING (reversal): undoes the clearing only, PDC goes back to Pending --}}
<div class="modal fade pd-md" id="reversalModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" id="reversalForm" class="modal-content">
      @csrf
      <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
      <div class="modal-header"><h5 class="modal-title">Cancel clearing</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="pd-note">Undoes the clearing (not the original cheque) and reverses its accounting entries. The PDC goes back to Pending so it can be cleared, bounced or returned again.</div>
        <label>Reversal date</label>
        <input type="date" name="reversal_date" class="form-control mb-2" max="{{ date('Y-m-d') }}" required>
        <label>Reason</label>
        <input type="text" name="reversal_reason" class="form-control" placeholder="e.g. Entered in error" required>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-dark">Confirm cancel</button></div>
    </form>
  </div>
</div>

{{-- HISTORY --}}
<div class="modal fade pd-md" id="historyModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Cheque history</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <table class="pd-mt">
          <thead><tr><th>Try</th><th>Event</th><th>Date</th><th>Doc no</th><th>Reason / charges</th><th>By</th></tr></thead>
          <tbody id="historyContent"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

{{-- ALLOCATIONS: invoices the cheque paid, each opens its document --}}
<div class="modal fade pd-md" id="allocationModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Invoices paid by <span id="allocation_modal_doc_no"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <table class="pd-mt">
          <thead><tr><th>Date</th><th>Invoice</th><th>Type</th><th class="n">Paid amount</th></tr></thead>
          <tbody id="allocationContent"></tbody>
          <tfoot id="allocationFoot" style="display:none"><tr><td colspan="3">Total</td><td class="n" id="allocationTotal"></td></tr></tfoot>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var baseUrl = {!! json_encode(url('/'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  var DEC = {{ $dec }};
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var fmt = function (v) { return (Number(v) || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  var $ = function (id) { return document.getElementById(id); };
  var show = function (id) { new bootstrap.Modal($(id)).show(); };
  var getJson = function (url) { return fetch(url, { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }); };

  // (2026-11-17) Clear window: the cheque date sets the earliest cleared date; a post-dated cheque explains itself
  var nice = function (v) { var d = new Date(v + 'T00:00:00'); return ('0' + d.getDate()).slice(-2) + '-' + d.toLocaleString('en-US', { month: 'short' }) + '-' + d.getFullYear(); };
  function clearDates(cd) {
    var today = @json(date('Y-m-d')), early = !!cd && cd > today, co = $('clear_cleared_on');
    co.min = cd || '';
    co.value = early ? '' : today;
    co.disabled = early;
    $('clearForm').querySelector('button[type=submit]').disabled = early;
    $('clearEarly').style.display = early ? '' : 'none';
    if (early) $('clearEarly').textContent = 'This cheque is dated ' + nice(cd) + ', after today, so it can be cleared from ' + nice(cd) + '. If the cheque date was changed, use the Date button on the cheque first.';
  }

  document.addEventListener('click', function (e) {
    var b;
    if ((b = e.target.closest('[data-clear]'))) {
      $('clearForm').action = baseUrl + '/pdc/' + b.dataset.clear + '/clear';
      clearDates((b.dataset.min || '').slice(0, 10));
      show('clearModal');
    } else if ((b = e.target.closest('[data-chqdate]'))) {
      $('chqDateForm').action = baseUrl + '/pdc/' + b.dataset.chqdate + '/cheque-date';
      $('chqDateNo').textContent = b.dataset.no ? '· ' + b.dataset.no : '';
      $('chqDateOld').value = b.dataset.date ? nice(b.dataset.date.slice(0, 10)) : 'not set';
      $('chqDateNew').value = (b.dataset.date || '').slice(0, 10);
      $('chqDateForm').querySelector('[name=reason]').value = '';
      show('chqDateModal');
    } else if ((b = e.target.closest('[data-return]'))) {
      $('returnForm').action = baseUrl + '/pdc/' + b.dataset.return + '/return';
      show('returnModal');
    } else if ((b = e.target.closest('[data-bounce]'))) {
      // ask the server first (already reconciled / not cleared) so the reason shows before the form
      var id = b.dataset.bounce, min = b.dataset.min || '';
      getJson(baseUrl + '/pdc/' + id + '/check-bounce').then(function (res) {
        if (!res.success) { alert(res.message || 'This PDC cannot be marked bounced.'); return; }
        $('bounceForm').action = baseUrl + '/pdc/' + id + '/bounce';
        $('bounce_date').min = min;
        show('bounceModal');
      }).catch(function () { alert('Error checking whether this PDC can be marked bounced.'); });
    } else if ((b = e.target.closest('[data-reverse]'))) {
      var rid = b.dataset.reverse;
      getJson(baseUrl + '/pdc/' + rid + '/check-reversal').then(function (res) {
        if (!res.success) { alert(res.message || 'This PDC cannot be cancelled.'); return; }
        $('reversalForm').action = baseUrl + '/pdc/' + rid + '/reversal';
        show('reversalModal');
      }).catch(function () { alert('Error checking whether this PDC can be cancelled.'); });
    } else if ((b = e.target.closest('[data-history]'))) {
      showHistory(b.dataset.history);
    } else if ((b = e.target.closest('[data-alloc]'))) {
      showAllocations(b.dataset.alloc, b.dataset.no);
    }
  });

  function showHistory(id) {
    $('historyContent').innerHTML = '<tr><td colspan="6" class="pd-empty">Loading…</td></tr>';
    show('historyModal');
    getJson(baseUrl + '/pdc/' + id + '/history').then(function (res) {
      if (!res.success || !res.data.length) {
        $('historyContent').innerHTML = '<tr><td colspan="6" class="pd-empty">No events yet (still pending, not presented).</td></tr>';
        return;
      }
      $('historyContent').innerHTML = res.data.map(function (ev) {
        var extra = [ev.reason, ev.charges ? ('Charges: ' + ev.charges) : null, ev.new_voucher_no ? ('New voucher: ' + ev.new_voucher_no) : null].filter(Boolean).join(' · ');
        return '<tr><td>' + esc(ev.attempt_no) + '</td><td><span class="pill s-' + esc(ev.event_type) + '">' + esc(ev.event_type) + '</span></td><td>' + esc(ev.event_date) + '</td><td>' + esc(ev.invoice_no) + '</td><td>' + esc(extra) + '</td><td>' + esc(ev.created_by) + '</td></tr>';
      }).join('');
    }).catch(function () { $('historyContent').innerHTML = '<tr><td colspan="6" class="pd-empty" style="color:#dc2626">Error loading history.</td></tr>'; });
  }

  function showAllocations(id, docNo) {
    $('allocation_modal_doc_no').textContent = docNo;
    $('allocationContent').innerHTML = '<tr><td colspan="4" class="pd-empty">Loading…</td></tr>';
    $('allocationFoot').style.display = 'none';
    show('allocationModal');
    getJson(baseUrl + '/pdc/' + id + '/allocations').then(function (res) {
      if (!(res.success && res.data && res.data.length)) {
        $('allocationContent').innerHTML = '<tr><td colspan="4" class="pd-empty">' + esc(res.message || 'No allocations found') + '</td></tr>';
        return;
      }
      var total = 0;
      $('allocationContent').innerHTML = res.data.map(function (a) {
        var amt = Math.abs(Number(a.paid_amount) || 0); total += amt;
        var inv = a.url
          ? '<a class="pd-doc" href="' + esc(a.url) + '" title="Open ' + esc(a.doc_kind || 'document') + '">' + esc(a.invoice_no) + ' <i class="mdi mdi-open-in-new"></i></a><span class="pd-kind">' + esc(a.doc_kind) + '</span>'
          : esc(a.invoice_no);
        return '<tr><td>' + esc(a.invoice_date) + '</td><td>' + inv + '</td><td>' + esc(a.invoice_type) + '</td><td class="n">' + fmt(amt) + '</td></tr>';
      }).join('');
      if (res.data.length > 1) { $('allocationTotal').textContent = fmt(total); $('allocationFoot').style.display = ''; }
    }).catch(function () { $('allocationContent').innerHTML = '<tr><td colspan="4" class="pd-empty" style="color:#dc2626">Error loading allocations.</td></tr>'; });
  }
})();
</script>
@endsection
