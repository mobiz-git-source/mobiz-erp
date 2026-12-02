{{-- Expense type form, shared by create / edit (2026-11-07).
     Expects: $accountExpense, optional $expenseMaster --}}
@php $em = $expenseMaster ?? null; $glSel = old('gl_id', $em->gl_id ?? ''); @endphp
<style>
  .ef-body { padding:18px; max-width:720px; }
  .ef-row { margin-bottom:14px; }
  .ef-row label { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin-bottom:4px; }
  .ef-row label.req:after { content:" *"; color:#c2362f; }
  .ef-row .fc { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px; font-size:.88rem; background:#fff; }
  .ef-row .fc:focus { outline:none; border-color:#4f46e5; box-shadow:var(--mz-focus-ring); }
  .ef-row small { display:block; color:#8a93a3; font-size:.74rem; margin-top:4px; }
  .ef-actions { display:flex; gap:8px; padding-top:6px; }
  .ef-actions button { height:38px; padding:0 20px; border-radius:9px; border:1px solid #4f46e5; background:#4f46e5; color:#fff; font-weight:600; font-size:.86rem; cursor:pointer; }
  .ef-actions a { height:38px; display:inline-flex; align-items:center; padding:0 16px; border-radius:9px; border:1px solid #e3e7ef; color:#334155 !important; font-weight:600; font-size:.86rem; }
</style>
<div class="ef-body">
  <div class="ef-row">
    <label class="req" for="name">Name</label>
    <input type="text" class="fc" id="name" name="name" placeholder="e.g. Fuel, Parking, Van wash" required maxlength="191" value="{{ old('name', $em->name ?? '') }}">
  </div>
  <div class="ef-row">
    <label class="req" for="gl_id">GL account</label>
    <select class="fc" id="gl_id" name="gl_id">
      <option value="0" @selected(empty($glSel))>Not linked</option>
      @foreach($accountExpense as $a)
        <option value="{{ $a->id }}" @selected((string) $glSel === (string) $a->id)>{{ $a->Code }} - {{ $a->name }}</option>
      @endforeach
    </select>
    <small>Expense accounts only. A type without a GL cannot be approved while account posting is on.</small>
  </div>
  <div class="ef-actions">
    <button type="submit"><i class="mdi mdi-content-save-outline"></i> Save</button>
    <a href="{{ route('expense-master.index') }}">Cancel</a>
  </div>
</div>
<script>
  // one submit only; the server also blocks duplicates with the idempotency token
  document.currentScript.closest('form').addEventListener('submit', function () {
    var b = this.querySelector('button[type=submit]'); if (b) { b.disabled = true; b.textContent = 'Saving…'; }
  });
</script>
