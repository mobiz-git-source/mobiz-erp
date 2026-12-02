@extends('layouts.layout')
@section('content')
{{-- ✅ (2026-10-22) Customer credit limit / credit days: pending changes for
     management approval + the change log. resources/views/customer/credit-approvals.blade.php --}}
@include('partials.mz-style')
<style>
.cca-chip { display:inline-block; padding:2px 10px; border-radius:999px; font-size:.7rem; font-weight:800; white-space:nowrap; }
.cca-chip.pending { background:#fffbeb; color:#b45309; }
.cca-chip.ok { background:#ecfdf5; color:#047857; }
.cca-chip.bad { background:#fef2f2; color:#b91c1c; }
.cca-chip.muted { background:#f3f4f6; color:#6b7280; }
.cca-old { color:#9ca3af; text-decoration:line-through; margin-right:6px; }
.cca-new { font-weight:800; }
.cca-up { color:#b91c1c; } .cca-down { color:#047857; }
.cca-sub { display:block; font-size:.72rem; color:var(--muted); }
.cca-h { display:flex; align-items:center; gap:10px; padding:12px 18px; border-bottom:1px solid var(--line); font-weight:800; font-size:.88rem; }
.cca-h .r { margin-left:auto; display:flex; gap:8px; align-items:center; }
.cca-h select { height:36px; min-width:240px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.82rem; }
.cca-table { width:100%; border-collapse:separate; border-spacing:0; font-size:.82rem; }
.cca-table th { background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:10px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
.cca-table td { padding:9px 10px; border-bottom:1px solid #f1f3f8; vertical-align:middle; white-space:nowrap; }
.cca-table tbody tr:hover td { background:#fafbff; }
.cca-actions { display:flex; gap:6px; align-items:center; }
.cca-actions input { height:32px; min-width:170px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.8rem; }
.cca-btn { height:32px; padding:0 12px; border-radius:8px; font-weight:800; font-size:.76rem; border:1px solid var(--line); background:#fff; cursor:pointer; }
.cca-btn.ok { background:#047857; border-color:#047857; color:#fff; }
.cca-btn.bad { color:#b91c1c; border-color:#fecaca; }
.cca-btn.bad:hover { background:#fef2f2; }
.cca-empty { color:var(--muted); padding:18px 10px !important; text-align:center; }
.cca-note { padding:10px 18px; font-size:.8rem; color:#1e40af; background:#eff6ff; border-bottom:1px solid var(--line); }
</style>
@php
    $fmt = fn ($v) => $v === null ? '-' : number_format((float) $v, $decimals);
    $days = fn ($v) => $v === null ? '-' : (int) $v;
    // (2026-11-16) credit days run in calendar months (30 = 1 month)
    $daysSub = function ($v) { $n = (int) $v; if ($v === null || $n <= 0) return ''; $m = intdiv($n, 30); $d = $n % 30;
        return '<span class="cca-sub">' . trim(($m ? $m . ' mo' : '') . ($m && $d ? ' + ' : '') . ($d ? $d . ' d' : '')) . '</span>'; };
    $terms = fn ($v) => ['CASH' => 'Cash', 'CREDIT' => 'Credit', 'BILLTOBILL' => 'Bill to bill'][strtoupper((string) $v)] ?? ($v ?: '-');
    $termsCell = function ($r, $showOld = true) use ($terms) {
        $old = $r->old_payment_terms ?? null; $new = $r->new_payment_terms ?? null;
        if ($new === null) return '-';
        if (!$showOld || strtoupper((string) $old) === strtoupper((string) $new)) return '<span class="cca-new">' . e($terms($new)) . '</span>';
        return '<span class="cca-old">' . e($terms($old)) . '</span><span class="cca-new">' . e($terms($new)) . '</span>';
    };
    $arrow = function ($old, $new) {
        if ($old === null || $new === null || (float) $old == (float) $new) return '';
        return (float) $new > (float) $old ? '<span class="cca-up">&#9650;</span>' : '<span class="cca-down">&#9660;</span>';
    };
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Bill type &amp; credit approvals</h1>
          <p>A change of bill type, credit limit or credit days applies only after a management user approves it · until then the current values stay in force · credit days count in calendar months</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('customer.index')])</div>
      </div>

      @if (session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if (session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif

      <div class="mz-card" style="overflow:hidden;margin-bottom:14px">
          <div class="cca-h">Pending <span class="cca-chip pending">{{ $pending->count() }}</span></div>
          @if (!$canApprove && $pending->count())
            <div class="cca-note">Only users with a management role can approve or reject.</div>
          @endif
          <div class="table-responsive">
            <table class="table cca-table">
              <thead>
                <tr><th>Customer</th><th>Bill type</th><th>Credit limit</th><th>Credit days</th><th>Requested by</th><th>Requested at</th><th>Action</th></tr>
              </thead>
              <tbody>
              @forelse ($pending as $r)
                <tr>
                  <td>{{ $r->customer_name }}</td>
                  <td>{!! $termsCell($r) !!}</td>
                  <td><span class="cca-old">{{ $fmt($r->old_credit_limit) }}</span><span class="cca-new">{{ $fmt($r->new_credit_limit) }}</span> {!! $arrow($r->old_credit_limit, $r->new_credit_limit) !!}</td>
                  <td><span class="cca-old">{{ $days($r->old_credit_days) }}</span><span class="cca-new">{{ $days($r->new_credit_days) }}</span> {!! $arrow($r->old_credit_days, $r->new_credit_days) !!}{!! $daysSub($r->new_credit_days) !!}</td>
                  <td>{{ $r->requested_by_name ?? '-' }}</td>
                  <td>{{ $r->requested_at ? sys_date($r->requested_at) . ' ' . substr($r->requested_at, 11, 5) : '-' }}</td>
                  <td>
                    @if ($canApprove)
                    <div class="cca-actions">
                      <form method="POST" action="{{ route('customer.credit.approve', $r->id) }}" onsubmit="return confirm('Approve and apply this change?');">
                        @csrf
                        <button type="submit" class="cca-btn ok">Approve</button>
                      </form>
                      <form method="POST" action="{{ route('customer.credit.reject', $r->id) }}" class="cca-actions">
                        @csrf
                        <input type="text" name="remarks" placeholder="Reason to reject" required aria-label="Reason to reject">
                        <button type="submit" class="cca-btn bad">Reject</button>
                      </form>
                    </div>
                    @else
                      <span class="cca-chip pending">Awaiting management</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="cca-empty">No pending changes.</td></tr>
              @endforelse
              </tbody>
            </table>
          </div>
      </div>

      <div class="mz-card" style="overflow:hidden">
          <div class="cca-h">Change log
            <form method="GET" action="{{ route('customer.credit.approvals') }}" class="r">
              <select name="customer_id" aria-label="Customer" onchange="this.form.submit()">
                <option value="">All customers</option>
                @foreach ($customers as $c)
                  <option value="{{ $c->id }}" @selected((string) $customerId === (string) $c->id)>{{ $c->name }}</option>
                @endforeach
              </select>
            </form>
          </div>
          <div class="table-responsive">
            <table class="table cca-table">
              <thead>
                <tr><th>Customer</th><th>Bill type</th><th>Credit limit</th><th>Credit days</th><th>Status</th><th>Requested by</th><th>Decided by</th><th>Decided at</th><th>Remarks</th></tr>
              </thead>
              <tbody>
              @forelse ($history as $r)
                @php
                    $st = [1 => ['ok', $r->change_type === 'create' ? 'Set on create' : 'Approved'], 2 => ['bad', 'Rejected'], 3 => ['muted', 'Replaced']][(int) $r->status] ?? ['muted', '-'];
                @endphp
                <tr>
                  <td>{{ $r->customer_name }}</td>
                  <td>{!! $termsCell($r, $r->change_type !== 'create') !!}</td>
                  <td>@if($r->change_type !== 'create')<span class="cca-old">{{ $fmt($r->old_credit_limit) }}</span>@endif<span class="cca-new">{{ $fmt($r->new_credit_limit) }}</span></td>
                  <td>@if($r->change_type !== 'create')<span class="cca-old">{{ $days($r->old_credit_days) }}</span>@endif<span class="cca-new">{{ $days($r->new_credit_days) }}</span>{!! $daysSub($r->new_credit_days) !!}</td>
                  <td><span class="cca-chip {{ $st[0] }}">{{ $st[1] }}</span></td>
                  <td>{{ $r->requested_by_name ?? '-' }}</td>
                  <td>{{ $r->decided_by_name ?? '-' }}</td>
                  <td>{{ $r->decided_at ? sys_date($r->decided_at) . ' ' . substr($r->decided_at, 11, 5) : '-' }}</td>
                  <td style="white-space:normal;">{{ $r->decision_remarks }}</td>
                </tr>
              @empty
                <tr><td colspan="9" class="cca-empty">No changes logged yet.</td></tr>
              @endforelse
              </tbody>
            </table>
          </div>
      </div>
    </div>
  </div>
</div>
@endsection
