{{-- VAS create / edit form script — include in @section('script') with the same $vas / $activities --}}
@php
    $isEdit  = !empty($vas);
    $packIds = collect($activities ?? [])->filter(fn ($a) => \App\Http\Controllers\MobizErpController::production_isPackingValue($a->is_packing ?? null))->pluck('id')->map(fn ($v) => (string) $v)->values();
@endphp
<script>
$(function () {
    var packIds = @json($packIds), isEdit = @json($isEdit), currentDef = @json((string) ($vas->vas_definition_id ?? ''));
    function syncPack(isPacking) {
        if (isPacking === undefined) isPacking = packIds.indexOf(String($('#vas_activity_id').val() || '')) >= 0;
        $('#vasPackPill').toggleClass('on', !!isPacking);
        $('#vasLabelHint').toggle(!!isPacking);
    }
    function row(kind, p) {
        var esc = function (t) { return $('<div>').text(t == null ? '' : t).html(); };
        return '<tr>' +
            '<td class="vas-rowname">' + esc(p.product_name) + '<input type="hidden" name="' + kind + '_product_id[]" value="' + p.product_id + '"></td>' +
            '<td>' + esc(p.unit_name) + '<input type="hidden" name="' + kind + '_unit_id[]" value="' + p.unit_id + '"></td>' +
            '<td class="num-col">' + esc(p.planned_quantity) + '<input type="hidden" name="' + kind + '_planned_qty[]" value="' + p.planned_quantity + '"></td>' +
            '<td class="num-col"><input type="number" step="0.001" min="0" class="form-control pf-num" name="' + kind + '_actual_qty[]" value="0" required></td>' +
            '</tr>';
    }
    function loadDefinition(id) {
        var empty = '<tr><td colspan="4" class="pf-empty">Select a VAS definition to load the items</td></tr>';
        if (!id) { $('#consumedTableBody, #producedTableBody').html(empty); return; }
        $('#consumedTableBody, #producedTableBody').html('<tr><td colspan="4" class="pf-empty">Loading…</td></tr>');
        $.post('{{ route("get-vas-definition-details") }}', { vas_definition_id: id, _token: '{{ csrf_token() }}' }, function (r) {
            if (!r.success) { $('#consumedTableBody, #producedTableBody').html('<tr><td colspan="4" class="pf-empty text-danger">Could not load the items</td></tr>'); return; }
            $('#location_store_id').html(r.location_store_id ? '<option value="' + r.location_store_id + '">' + $('<div>').text(r.location_store_name).html() + '</option>' : '<option value="">No location on the definition</option>');
            $('#vas_activity_id').html(r.vas_activity_id ? '<option value="' + r.vas_activity_id + '">' + $('<div>').text(r.vas_activity_name).html() + '</option>' : '<option value="">No activity on the definition</option>');
            if (r.vas_activity_id && r.vas_activity_is_packing && packIds.indexOf(String(r.vas_activity_id)) < 0) packIds.push(String(r.vas_activity_id));
            syncPack();
            $('#consumedTableBody').html((r.consumed_products || []).map(function (p) { return row('consumed', p); }).join('') || '<tr><td colspan="4" class="pf-empty">No consumed items on this definition</td></tr>');
            $('#producedTableBody').html((r.produced_products || []).map(function (p) { return row('produced', p); }).join('') || '<tr><td colspan="4" class="pf-empty">No produced items on this definition</td></tr>');
        }).fail(function () { $('#consumedTableBody, #producedTableBody').html('<tr><td colspan="4" class="pf-empty text-danger">Could not load the items — try again</td></tr>'); });
    }

    if (window.jQuery && $.fn.select2) { $('#vas_definition_id').select2({ placeholder: 'Select VAS definition', width: '100%' }); }
    $('#vas_definition_id').on('change', function () {
        var id = $(this).val();
        if (isEdit && id !== currentDef && !confirm('Changing the definition reloads the items — entered quantities are lost. Continue?')) {
            $(this).val(currentDef).trigger('change.select2');
            return;
        }
        currentDef = id;
        loadDefinition(id);
    });
    $('#vas_activity_id').on('change', function () { syncPack(); });
    syncPack();
    if (!isEdit && $('#vas_definition_id').val()) loadDefinition($('#vas_definition_id').val());

    function hasQty(kind) {
        var n = 0, any = false;
        $('input[name="' + kind + '_actual_qty[]"]').each(function () { n++; if (parseFloat(this.value) > 0) any = true; });
        $('#' + kind + '-tab').toggleClass('text-danger', n > 0 && !any);
        return n === 0 || any;
    }
    $(document).on('input change', 'input[name$="_actual_qty[]"]', function () { hasQty('consumed'); hasQty('produced'); });
    $(document).on('wheel', 'input[type=number]', function () { $(this).blur(); });

    $('#vasForm').on('submit', function (e) {
        var msg = [];
        if (!$('#vas_definition_id').val()) msg.push('Select a VAS definition.');
        if (!$('input[name="consumed_actual_qty[]"]').length && !$('input[name="produced_actual_qty[]"]').length) msg.push('The definition has no items.');
        if (!hasQty('consumed')) msg.push('Enter the actual quantity of at least one consumed item.');
        if (!hasQty('produced')) msg.push('Enter the actual quantity of at least one produced item.');
        if (msg.length) { e.preventDefault(); alert(msg.join('\n')); return false; }
        $('#submitBtn').prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Saving…');
    });
});
</script>
