{{-- (2026-12-17) Expense type form, shared by create and edit. The server applies the same rules
     (MobizErpController::serviceType_checked):
     - General: the Expense GL is an Expense account.
     - Employee: the amount is recovered from the employee through payroll, so the type posts to the GL of its
       deduction code (Allowance master) — the payment and the payroll deduction hit the same account and the company
       carries no expense. No separate GL choice.
     - Once the type has postings its GL is fixed. --}}
@php
    $st = $serviceType ?? null;
    $locked = !empty($glLocked);
    $vType = old('expense_type', $st->expense_type ?? '');
    $vDed = old('deduction_code', $st->deduction_code ?? '');
    $vGl = old('expense_gl_id', $st->expense_gl_id ?? '');
    $vUnit = old('base_unit_id', $st->base_unit_id ?? '');
    $vTax = old('tax_id', $st->tax_id ?? ($tax->firstWhere('is_default', 1)->id ?? ''));
    $curGl = ($st && $st->expense_gl_id) ? \App\Models\AccountHead::find($st->expense_gl_id) : null;
    $glLabel = fn ($a) => $a ? trim(($a->Code ?? '') . ' - ' . $a->name, ' -') : '';
    $dedInfo = $deductionCodes->mapWithKeys(fn ($d) => [$d->id => [
        'gl' => $d->gl_id && isset($dedGls[$d->gl_id]) ? $glLabel($dedGls[$d->gl_id]) : null,
        'type' => $d->gl_id && isset($dedGls[$d->gl_id]) ? $dedGls[$d->gl_id]->account_type : null,
    ]]);
@endphp
<style>
  .required:after{content:" *";color:#dc2626}
  .et-note{font-size:12.5px;color:#64748b;margin-top:5px;line-height:1.45}
  .et-post{display:flex;gap:8px;align-items:center;padding:9px 12px;border:1px solid #e2e8f0;border-radius:6px;background:#f8fafc;font-size:14px}
  .et-post b{color:#1e3a8a}
  .et-warn{color:#b45309}
  .et-bad{color:#dc2626}
  .et-lock{background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;border-radius:6px;padding:8px 12px;font-size:13px;margin-bottom:12px}
</style>
@if($locked)<div class="et-lock"><i class="mdi mdi-lock-outline"></i> {{ $glLockMessage }} Name, unit and tax can still change.</div>@endif
<div class="row">
  <div class="col-md-12"><div class="form-group row">
    <label class="col-sm-2 col-form-label required">Name</label>
    <div class="col-sm-9"><input type="text" class="form-control" name="name" required maxlength="255" value="{{ old('name', $st->name ?? '') }}" placeholder="Expense type name"></div>
  </div></div>

  <div class="col-md-12"><div class="form-group row">
    <label class="col-sm-2 col-form-label required">Expense type</label>
    <div class="col-sm-9">
      @if($locked)<input type="hidden" name="expense_type" value="{{ $st->expense_type }}">@endif
      <select class="form-control" id="expense_type" {{ $locked ? 'disabled' : 'name=expense_type' }} required>
        <option value="">Select</option>
        <option value="General" @selected($vType === 'General')>General — a cost of the company</option>
        <option value="Employee" @selected($vType === 'Employee')>Employee — recovered from the employee's salary</option>
      </select>
    </div>
  </div></div>

  {{-- Employee: deduction code, and the account it posts to --}}
  <div class="col-md-12 et-emp"><div class="form-group row">
    <label class="col-sm-2 col-form-label required">Deduction code</label>
    <div class="col-sm-9">
      @if($locked)<input type="hidden" name="deduction_code" value="{{ $st->deduction_code }}">@endif
      <select class="form-control form-control-lg gl-select" id="deduction_code" {{ $locked ? 'disabled' : 'name=deduction_code' }}>
        <option value="">Select deduction code</option>
        @foreach($deductionCodes as $d)
          <option value="{{ $d->id }}" @selected((string) $vDed === (string) $d->id)>{{ $d->name }}{{ $dedInfo[$d->id]['gl'] ? '' : ' (no GL yet)' }}</option>
        @endforeach
      </select>
      <div class="et-note">Payroll deducts the amount from the employee using this code.</div>
    </div>
  </div></div>
  <div class="col-md-12 et-emp"><div class="form-group row">
    <label class="col-sm-2 col-form-label">Posts to</label>
    <div class="col-sm-9">
      <div class="et-post" id="et_emp_gl">—</div>
      <div class="et-note">The deduction code's GL, so the payment and the salary deduction use one account and the company has no expense left.
        Best an asset account such as "Employee fines recoverable": it shows what employees still owe. Set it in Allowance master.</div>
    </div>
  </div></div>

  {{-- General: Expense GL --}}
  <div class="col-md-12 et-gen"><div class="form-group row">
    <label class="col-sm-2 col-form-label required">Expense GL</label>
    <div class="col-sm-9">
      @if($locked)<input type="hidden" name="expense_gl_id" value="{{ $st->expense_gl_id }}">@endif
      <select class="form-control form-control-lg gl-select" id="expense_gl_id" {{ $locked ? 'disabled' : 'name=expense_gl_id' }}>
        <option value="">Select</option>
        @if($curGl && !$expenseAccounts->contains('id', $curGl->id))
          <option value="{{ $curGl->id }}" @selected((string) $vGl === (string) $curGl->id)>{{ $glLabel($curGl) }} ({{ $curGl->account_type }})</option>
        @endif
        @foreach($expenseAccounts as $a)
          <option value="{{ $a->id }}" @selected((string) $vGl === (string) $a->id)>{{ $glLabel($a) }}</option>
        @endforeach
      </select>
      @if($curGl && $curGl->account_type !== 'Expense' && $vType === 'General')
        <div class="et-note et-warn">Now posts to {{ $glLabel($curGl) }}, a {{ $curGl->account_type }} account.</div>
      @endif
    </div>
  </div></div>

  <div class="col-md-12"><div class="form-group row">
    <label class="col-sm-2 col-form-label required">Unit</label>
    <div class="col-sm-9">
      <select class="form-control form-control-lg gl-select" name="base_unit_id" required>
        <option value="">Select</option>
        @foreach($unit as $u)<option value="{{ $u->id }}" @selected((string) $vUnit === (string) $u->id)>{{ $u->name }}</option>@endforeach
      </select>
    </div>
  </div></div>

  <div class="col-md-12"><div class="form-group row">
    <label class="col-sm-2 col-form-label required">Tax</label>
    <div class="col-sm-9">
      <select class="form-control form-control-lg gl-select" name="tax_id" required>
        @foreach($tax as $tx)<option value="{{ $tx->id }}" @selected((string) $vTax === (string) $tx->id)>{{ $tx->name }} ({{ rtrim(rtrim(number_format((float) $tx->percentage, 2), '0'), '.') }}%)</option>@endforeach
        @if(!$tax->contains(fn ($x) => (float) $x->percentage == 0))<option value="novat" @selected($vTax === 'novat')>No VAT (0%)</option>@endif
      </select>
    </div>
  </div></div>
</div>
<script>
window.etDed = @json($dedInfo);
document.addEventListener('DOMContentLoaded', function () {
  var $ = window.jQuery;
  $('.gl-select').select2({ width: '100%', placeholder: 'Select', allowClear: true });
  function sync() {
    var emp = $('#expense_type').val() === 'Employee';
    $('.et-emp').toggle(emp); $('.et-gen').toggle(!emp);
    $('#deduction_code').prop('required', emp && !$('#deduction_code').prop('disabled'));
    $('#expense_gl_id').prop('required', !emp && !$('#expense_gl_id').prop('disabled'));
    var d = window.etDed[$('#deduction_code').val()], box = document.getElementById('et_emp_gl');
    if (!$('#deduction_code').val()) { box.innerHTML = '<span class="text-muted">Choose the deduction code</span>'; return; }
    if (!d || !d.gl) { box.innerHTML = '<span class="et-bad">This deduction code has no GL. Set its GL in Allowance master first.</span>'; return; }
    box.textContent = '';
    var b = document.createElement('b'); b.textContent = d.gl; box.appendChild(b);
    var t = document.createElement('span'); t.className = d.type === 'Asset' ? 'text-muted' : 'et-warn';
    t.textContent = ' (' + d.type + ' account)'; box.appendChild(t);
  }
  $('#expense_type, #deduction_code').on('change', sync);
  sync();
});
</script>
