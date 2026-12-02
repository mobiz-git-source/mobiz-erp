@extends('layouts.layout')
@section('content')
@include('pm._ui', ['users' => collect()])
@php
    $p  = $project;
    $pf = $prefill ?? [];
    $v  = fn ($k, $d = null) => old($k, $p ? $p->{$k} : ($pf[$k] ?? $d));
@endphp
<style>
  .pf-grid { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:14px 16px; padding:16px 18px; }
  .pf-grid .w2 { grid-column:span 2; } .pf-grid .w4 { grid-column:1/-1; }
  @media (max-width:900px) { .pf-grid { grid-template-columns:1fr 1fr; } }
  @media (max-width:560px) { .pf-grid { grid-template-columns:1fr; } .pf-grid .w2 { grid-column:auto; } }
  .pf-pkg { display:flex; flex-wrap:wrap; gap:10px; padding:4px 18px 18px; }
  .pf-pkg label { display:flex; align-items:center; gap:8px; border:1px solid var(--line); border-radius:12px; padding:8px 12px; background:#fff; }
  .pf-pkg input { width:72px; text-align:right; }
  .pf-foot { display:flex; justify-content:flex-end; gap:8px; padding:12px 18px; border-top:1px solid var(--line); }
  .pf-sec { padding:14px 18px 0; font-weight:700; font-size:.9rem; }
  .pf-hint { font-size:.74rem; color:var(--muted); margin-top:4px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pm">
      <div class="mz-hero">
        <div><h1>{{ $p ? 'Edit · ' . $p->name : 'New client project' }}</h1><p>{{ $p ? $p->code : 'Client, package, account manager and how the client approves' }}</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => $p ? route('pm.projects.show', $p->id) : route('pm.projects')])</div>
      </div>
      @include('pm._nav')
      @if($errors->any())<div class="mz-alert err"><b>Please check:</b><ul style="margin:4px 0 0 18px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

      <form method="POST" action="{{ $p ? route('pm.projects.update', $p->id) : route('pm.projects.store') }}" id="pfForm">
        @csrf
        @if($p) @method('PUT') @endif
        <div class="mz-card" style="overflow:hidden">
          <div class="pf-sec">Project</div>
          <div class="pf-grid">
            <div class="w2"><span class="pm-lbl">Project name *</span><input class="fc" name="name" value="{{ $v('name') }}" required maxlength="150" placeholder="e.g. Acme Foods — Social media"></div>
            <div><span class="pm-lbl">Type</span>
              <select class="fc" name="kind" id="pfKind">
                <option value="retainer" @selected($v('kind', 'retainer') === 'retainer')>Monthly package (retainer)</option>
                <option value="one_off" @selected($v('kind') === 'one_off')>One-off project</option>
              </select></div>
            <div><span class="pm-lbl">Status</span>
              <select class="fc" name="status">@foreach(['active', 'paused', 'completed', 'cancelled'] as $s)<option value="{{ $s }}" @selected($v('status', 'active') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
            <div class="w2"><span class="pm-lbl">Customer</span>
              <select class="fc" name="customer_id"><option value="">— not linked —</option>@foreach($customers as $c)<option value="{{ $c->id }}" @selected((string) $v('customer_id') === (string) $c->id)>{{ $c->name }}</option>@endforeach</select>
              <div class="pf-hint">For invoicing. A won CRM lead can be linked below.</div></div>
            <div class="w2"><span class="pm-lbl">From CRM lead</span>
              <select class="fc" name="lead_id"><option value="">—</option>@foreach($leads as $l)<option value="{{ $l->id }}" @selected((string) $v('lead_id') === (string) $l->id)>{{ $l->name }}</option>@endforeach</select></div>
            <div><span class="pm-lbl">Account manager</span>
              <select class="fc" name="account_manager_id"><option value="">—</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected((string) $v('account_manager_id', $p ? null : Auth::id()) === (string) $u->id)>{{ $u->name }}</option>@endforeach</select></div>
            <div><span class="pm-lbl">Start date</span><input class="fc" type="date" name="start_date" value="{{ $v('start_date', now()->startOfMonth()->toDateString()) }}"></div>
            <div><span class="pm-lbl">End date</span><input class="fc" type="date" name="end_date" value="{{ $v('end_date') }}"></div>
            <div><span class="pm-lbl">Monthly fee</span><input class="fc" type="number" step="0.01" min="0" name="monthly_fee" value="{{ $v('monthly_fee') }}" style="text-align:right"></div>
          </div>

          <div class="pf-sec" id="pfPkgT">Monthly package</div>
          <div class="pf-hint" style="padding:2px 18px 6px" id="pfPkgH">Each month these deliverables are created automatically. A single month can still be changed on the project page.</div>
          <div class="pf-pkg" id="pfPkg">
            @foreach($types as $t)
              <label><span class="pm-chip" style="--c:{{ $t->color }}">{{ $t->name }}</span><input class="fc" type="number" min="0" max="500" name="items[{{ $t->id }}]" value="{{ old('items.' . $t->id, $items[$t->id] ?? 0) }}"> / month</label>
            @endforeach
          </div>

          <div class="pf-sec">Billing</div>
          <div class="pf-hint" style="padding:2px 18px 0">Invoices are created as job invoice drafts (Projects → Billing) and approved in Job invoices, which posts receivables, VAT and revenue.</div>
          <div class="pf-grid">
            <div><span class="pm-lbl">How this project is billed</span>
              <select class="fc" name="billing_mode" id="pfBill">
                @foreach(['retainer' => 'Monthly fee (retainer)', 'per_item' => 'Per finished item', 'milestone' => 'Milestones (one-off)', 'none' => 'Not billed here'] as $k => $l)
                  <option value="{{ $k }}" @selected($v('billing_mode', 'retainer') === $k)>{{ $l }}</option>@endforeach
              </select></div>
            <div class="w2"><span class="pm-lbl">Service product on the invoice</span>
              <select class="fc" name="service_product_id"><option value="">— pick —</option>@foreach($products as $pr)<option value="{{ $pr->id }}" @selected((string) $v('service_product_id') === (string) $pr->id)>{{ $pr->name }}</option>@endforeach</select>
              <div class="pf-hint">Gives the revenue account and VAT. Products of type “Service”.</div></div>
            <div data-bill="retainer"><span class="pm-lbl">Bill the month</span>
              <select class="fc" name="bill_timing">
                <option value="advance" @selected($v('bill_timing', 'advance') === 'advance')>In advance (start of month)</option>
                <option value="arrears" @selected($v('bill_timing') === 'arrears')>In arrears (after month end)</option>
              </select></div>
            <div data-bill="retainer"><span class="pm-lbl">Invoice lines</span>
              <select class="fc" name="line_mode">
                <option value="single" @selected($v('line_mode', 'single') === 'single')>One line: the monthly fee</option>
                <option value="per_type" @selected($v('line_mode') === 'per_type')>A line per type (qty × price)</option>
              </select></div>
            <div data-bill="retainer" style="display:flex;align-items:flex-end"><label style="display:flex;gap:8px;align-items:center;font-size:.84rem;padding-bottom:8px">
              <input type="hidden" name="extras_billable" value="0"><input type="checkbox" name="extras_billable" value="1" @checked((int) $v('extras_billable', 1) === 1)> Bill items above the package</label></div>
            <div class="w2"><span class="pm-lbl">Note on invoices</span><input class="fc" name="invoice_note" value="{{ $v('invoice_note') }}" maxlength="255" placeholder="e.g. PO 4500123"></div>
          </div>
          <div data-bill="prices">
            <div class="pf-hint" style="padding:0 18px 6px">Price per type — used for per-type lines, extras and per-item billing.</div>
            <div class="pf-pkg">
              @foreach($types as $t)
                <label><span class="pm-chip" style="--c:{{ $t->color }}">{{ $t->name }}</span><input class="fc" type="number" step="0.01" min="0" name="prices[{{ $t->id }}]" value="{{ old('prices.' . $t->id, $prices[$t->id] ?? '') }}" style="width:110px"> each</label>
              @endforeach
            </div>
          </div>
          <div data-bill="milestone" style="padding:0 18px 14px">
            <span class="pm-lbl">Milestones</span>
            <table class="mz-tbl" id="pfMs"><thead><tr><th>Milestone</th><th class="n" style="width:150px">Amount</th><th style="width:170px">Due</th><th style="width:40px"></th></tr></thead><tbody>
              @foreach($milestones as $i => $ms)
                <tr><td><input type="hidden" name="milestones[{{ $i }}][id]" value="{{ $ms->id }}"><input class="fc" name="milestones[{{ $i }}][name]" value="{{ $ms->name }}" maxlength="150"></td>
                  <td><input class="fc" type="number" step="0.01" min="0" name="milestones[{{ $i }}][amount]" value="{{ $ms->amount + 0 }}" style="text-align:right"></td>
                  <td><input class="fc" type="date" name="milestones[{{ $i }}][due_date]" value="{{ $ms->due_date }}"></td>
                  <td>@if(isset($billedMs[$ms->id]))<span class="pm-tag ok" title="Invoiced">{{ $billedMs[$ms->id] }}</span>@else<button type="button" class="pm-x" data-rm-ms>×</button>@endif</td></tr>
              @endforeach
            </tbody></table>
            <button type="button" class="pm-btn sm" id="pfMsAdd" style="margin-top:6px">+ Milestone</button>
          </div>

          <div class="pf-sec">Client approvals</div>
          <div class="pf-grid">
            <div><span class="pm-lbl">Send approvals by</span>
              <select class="fc" name="approval_channel">
                @foreach(['both' => 'Link and WhatsApp', 'link' => 'Link only', 'whatsapp' => 'WhatsApp only'] as $k => $l)<option value="{{ $k }}" @selected($v('approval_channel', 'both') === $k)>{{ $l }}</option>@endforeach
              </select></div>
            <div><span class="pm-lbl">Client contact</span><input class="fc" name="client_contact" value="{{ $v('client_contact') }}" maxlength="120"></div>
            <div><span class="pm-lbl">WhatsApp number</span><input class="fc" name="client_phone" value="{{ $v('client_phone') }}" maxlength="30" placeholder="+9715…"></div>
            <div><span class="pm-lbl">Email</span><input class="fc" type="email" name="client_email" value="{{ $v('client_email') }}" maxlength="150"></div>
            <div class="w4"><span class="pm-lbl">Files folder on your server</span><input class="fc" name="files_root" value="{{ $v('files_root') }}" maxlength="500" placeholder="\\nas\clients\acme  or  /mnt/clients/acme">
              <div class="pf-hint">Raw footage and final files stay on your server — Mobiz only keeps the paths.</div></div>
            <div class="w4"><span class="pm-lbl">Notes</span><textarea class="fc" name="notes" rows="3" maxlength="5000">{{ $v('notes') }}</textarea></div>
          </div>
          <div class="pf-foot">
            <a class="pm-btn" href="{{ $p ? route('pm.projects.show', $p->id) : route('pm.projects') }}">Cancel</a>
            <button class="pm-btn pri" type="submit" id="pfSave"><i class="mdi mdi-content-save-outline"></i> {{ $p ? 'Save project' : 'Create project' }}</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  (function () {
    const k = document.getElementById('pfKind');
    const sync = () => { const r = k.value === 'retainer'; document.getElementById('pfPkgT').textContent = r ? 'Monthly package' : 'Deliverables (add them on the project page)'; document.getElementById('pfPkg').style.display = r ? '' : 'none'; document.getElementById('pfPkgH').style.display = r ? '' : 'none'; };
    k.addEventListener('change', sync); sync();
    const b = document.getElementById('pfBill');
    const bsync = () => {
      const m = b.value;
      document.querySelectorAll('[data-bill="retainer"]').forEach(x => x.style.display = m === 'retainer' ? '' : 'none');
      document.querySelectorAll('[data-bill="prices"]').forEach(x => x.style.display = (m === 'retainer' || m === 'per_item') ? '' : 'none');
      document.querySelectorAll('[data-bill="milestone"]').forEach(x => x.style.display = m === 'milestone' ? '' : 'none');
    };
    b.addEventListener('change', bsync); bsync();
    let msN = {{ count($milestones) }};
    document.getElementById('pfMsAdd').addEventListener('click', () => {
      const i = msN++;
      document.querySelector('#pfMs tbody').insertAdjacentHTML('beforeend', '<tr><td><input class="fc" name="milestones[' + i + '][name]" maxlength="150" placeholder="e.g. 50% on start"></td>' +
        '<td><input class="fc" type="number" step="0.01" min="0" name="milestones[' + i + '][amount]" style="text-align:right"></td><td><input class="fc" type="date" name="milestones[' + i + '][due_date]"></td>' +
        '<td><button type="button" class="pm-x" data-rm-ms>×</button></td></tr>');
    });
    document.getElementById('pfMs').addEventListener('click', e => { if (e.target.closest('[data-rm-ms]')) e.target.closest('tr').remove(); });
    document.getElementById('pfForm').addEventListener('submit', () => { const b = document.getElementById('pfSave'); b.disabled = true; b.textContent = 'Saving…'; });
  })();
</script>
@endsection
