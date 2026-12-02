{{-- Shared by create / edit (2026-11-11). Needs: $products, $blocked (item_id => reason),
     $firstProductionDate, optional $materialCost. --}}
@php
  $mc = $materialCost ?? null;
  $maxDate = !empty($firstProductionDate) ? \Carbon\Carbon::parse($firstProductionDate)->subDay()->toDateString() : null;
  $selItem = old('item_id', $mc->item_id ?? '');
  $dec = (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
  $oldUnit = (string) old('unit_id', $mc->unit_id ?? '');
  $openCount = collect($products)->reject(fn ($p) => isset($blocked[$p->id]))->count();
@endphp
<style>
  .mcf .mcf-grid { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:14px 16px; align-items:start; }
  @media (max-width:1100px) { .mcf .mcf-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } }
  @media (max-width:640px) { .mcf .mcf-grid { grid-template-columns:1fr; } }
  .mcf label { display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin:0 0 5px; }
  .mcf label.req::after { content:' *'; color:#dc2626; }
  .mcf .fc { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px; font-size:.86rem; background:#fff; outline:none; }
  .mcf textarea.fc { height:auto; min-height:76px; padding:8px 11px; }
  .mcf .fc:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .mcf input[type=number]::-webkit-outer-spin-button, .mcf input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .mcf input[type=number] { -moz-appearance:textfield; }
  .mcf .span2 { grid-column:1 / -1; }
  .mcf .hint { font-size:.74rem; color:var(--muted); margin-top:4px; }
  .mcf .uc { display:flex; align-items:center; justify-content:space-between; gap:10px; height:38px; padding:0 12px; border-radius:9px; background:#eef0ff; color:var(--accent); font-weight:800; font-variant-numeric:tabular-nums; }
  .mcf .uc small { font-weight:600; color:var(--muted); }
  .mcf .foot { display:flex; justify-content:flex-end; gap:8px; padding-top:16px; margin-top:16px; border-top:1px solid var(--line); }
  .mcf .select2-container { width:100% !important; }
  .mcf .select2-container--default .select2-selection--single { height:38px !important; border:1px solid #e3e7ef !important; border-radius:9px !important; display:flex !important; align-items:center; padding:0 !important; }
  .mcf .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:36px !important; padding:0 30px 0 11px !important; margin:0 !important; font-size:.86rem; color:var(--ink); width:100%; }
  .mcf .select2-container--default .select2-selection--single .select2-selection__arrow { height:36px !important; top:0 !important; right:6px !important; }
  .mcf .select2-container--default.select2-container--focus .select2-selection--single,
  .mcf .select2-container--default.select2-container--open .select2-selection--single { border-color:var(--accent) !important; box-shadow:var(--mz-focus-ring); }
  .select2-results__option[aria-disabled=true] { color:#9aa1ad; font-size:.8rem; }
  .mcf .mz-btn.primary { background:var(--accent); border-color:var(--accent); color:#fff !important; }
  .mcf .mz-btn.primary[disabled] { opacity:.6; }
</style>

<div class="mz-note" style="margin-bottom:14px">
  A manual cost is an <b>opening cost</b> for an item that has no purchase, production or VAS yet. Items that already have one are
  greyed out with the reason — their cost comes from that document. {{ $openCount }} of {{ count($products) }} items can take a manual cost.
</div>

<div class="mcf">
  <div class="mcf-grid">
    <div class="span2">
      <label class="req" for="item_id">Item</label>
      <select class="fc" id="item_id" name="item_id" required>
        <option value="">Select item</option>
        @foreach($products as $product)
          @php $why = $blocked[$product->id] ?? null; @endphp
          <option value="{{ $product->id }}" {{ (string) $selItem === (string) $product->id ? 'selected' : '' }} {{ $why ? 'disabled' : '' }}>
            {{ $product->name }}{{ $product->code ? ' ('.$product->code.')' : '' }}{{ $why ? ' — '.$why : '' }}
          </option>
        @endforeach
      </select>
    </div>

    <div>
      <label class="req" for="unit_id">Unit</label>
      <select class="fc" name="unit_id" id="unit_id" required><option value="">Select item first</option></select>
    </div>

    <div>
      <label class="req" for="in_date">Date</label>
      <input type="date" class="fc" id="in_date" name="in_date" required
             value="{{ old('in_date', $mc ? \Carbon\Carbon::parse($mc->in_date)->toDateString() : '') }}"
             @if($maxDate) max="{{ $maxDate }}" @endif>
      @if($maxDate)<div class="hint">Before the first production ({{ sys_date($firstProductionDate) }}).</div>@endif
    </div>

    <div>
      <label class="req" for="quantity">Quantity</label>
      <input type="number" class="fc" id="quantity" name="quantity" required step="0.001" min="0.001" placeholder="0"
             value="{{ old('quantity', $mc ? (float) $mc->quantity : '') }}">
    </div>

    <div>
      <label class="req" for="total_value">Total value</label>
      <input type="number" class="fc" id="total_value" name="total_value" required step="any" min="0" placeholder="0.00"
             value="{{ old('total_value', $mc ? (float) $mc->total_value : '') }}">
    </div>

    <div>
      <label>Unit cost</label>
      <div class="uc"><span id="mcUc">—</span><small>total ÷ qty</small></div>
    </div>

    <div class="span2">
      <label for="notes">Notes</label>
      <textarea class="fc" name="notes" id="notes" maxlength="500" placeholder="Where the opening cost comes from">{{ old('notes', $mc->notes ?? '') }}</textarea>
    </div>
  </div>
  <input type="hidden" name="reference_type" value="manual">

  <div class="foot">
    <a href="{{ route('material-costs.index') }}" class="mz-btn">Cancel</a>
    <button type="submit" class="mz-btn primary" id="mcSave"><i class="mdi mdi-content-save"></i> {{ $mc ? 'Update' : 'Save' }}</button>
  </div>
</div>

@push('mcf-script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(function () {
    var DEC = {{ $dec }}, MAXD = @json($maxDate);
    var oldUnit = @json($oldUnit);
    var $item = $('#item_id'), $unit = $('#unit_id');
    if ($.fn.select2) { $item.select2({ placeholder: 'Select item', width: '100%' }); }

    function loadUnits(id, keep) {
        if (!id) { $unit.html('<option value="">Select item first</option>'); return; }
        $unit.html('<option value="">Loading…</option>');
        $.get({!! json_encode(url('/get-units')) !!} + '/' + id).done(function (r) {
            $unit.empty().append('<option value="">Select unit</option>');
            (r.units || []).forEach(function (u) { $unit.append($('<option>', { value: u.id, text: u.name })); });
            if (keep) { $unit.val(keep); }
        }).fail(function () { $unit.html('<option value="">No units found</option>'); });
    }
    $item.on('change', function () { loadUnits(this.value, oldUnit); oldUnit = ''; });
    if ($item.val()) { loadUnits($item.val(), oldUnit); oldUnit = ''; }

    function uc() {
        var q = parseFloat($('#quantity').val()) || 0, t = parseFloat($('#total_value').val()) || 0;
        $('#mcUc').text(q > 0 ? (t / q).toFixed(DEC) : '—');
    }
    $('#quantity, #total_value').on('input', uc); uc();

    $('#in_date').on('change', function () {
        if (MAXD && this.value && this.value > MAXD) { this.value = MAXD; $(this).next('.hint').css('color', '#dc2626'); }
    });
    $('#mcForm').on('submit', function () { $('#mcSave').prop('disabled', true).text('Saving…'); });
});
</script>
@endpush
