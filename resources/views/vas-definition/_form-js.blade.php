{{-- (2026-11-16) script for vas-definition._form --}}
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script>
$(function () {
  var UNITS = {!! json_encode(url('get-bom-units')) !!};
  var s2 = function ($el, ph) { if ($.fn.select2) $el.select2({ placeholder: ph, allowClear: true, width: '100%' }); };
  var esc = function (t) { return $('<div>').text(t == null ? '' : String(t)).html(); };

  function loadUnits($unit, productId, selected) {
    if (!productId) { $unit.html('<option value="">Select unit</option>'); s2($unit, 'Select unit'); return; }
    $unit.html('<option value="">Loading…</option>');
    $.getJSON(UNITS + '/' + productId).done(function (r) {
      var units = (r && r.units) || [], h = '<option value="">' + (units.length ? 'Select unit' : 'No units found') + '</option>';
      units.forEach(function (u) { h += '<option value="' + esc(u.id) + '"' + (String(selected) === String(u.id) ? ' selected' : '') + '>' + esc(u.name) + '</option>'; });
      $unit.html(h);
      if (units.length === 1 && !selected) $unit.val(String(units[0].id));
      s2($unit, 'Select unit');
    }).fail(function () { $unit.html('<option value="">Could not load units</option>'); s2($unit, 'Select unit'); });
  }

  ['consumed', 'produced'].forEach(function (side) {
    var $t = $('#' + side + 'Table');
    s2($t.find('.' + side + '-product'), 'Select product');
    $t.find('tbody tr').each(function () {
      var $r = $(this), $u = $r.find('.' + side + '-unit');
      loadUnits($u, $r.find('.' + side + '-product').val(), $u.data('selected'));
    });
    $t.on('change', '.' + side + '-product', function () { loadUnits($(this).closest('tr').find('.' + side + '-unit'), this.value, null); });
  });
  s2($('#vdForm select[name=location_store_id]'), 'Select location');
  s2($('#vdForm select[name=vas_activity_id]'), 'Select activity');

  $('.add[data-side]').on('click', function () {
    var side = $(this).data('side'), $tb = $('#' + side + 'Table tbody');
    var $tr = $('<tr>' +
      '<td><select class="fc select2 ' + side + '-product" name="' + side + '_product_id[]">' + $('#vdProductOptions').html() + '</select></td>' +
      '<td><select class="fc select2 ' + side + '-unit" name="' + side + '_unit[]"><option value="">Select unit</option></select></td>' +
      '<td><input type="number" step="any" min="0" class="fc" name="' + side + '_quantity[]" value="1"></td>' +
      '<td><button type="button" class="rm" data-side="' + side + '" title="Remove line"><i class="mdi mdi-close"></i></button></td></tr>');
    $tb.append($tr);
    s2($tr.find('.' + side + '-product'), 'Select product'); s2($tr.find('.' + side + '-unit'), 'Select unit');
    $tr.find('.' + side + '-product').select2 ? $tr.find('.' + side + '-product').select2('open') : null;
  });
  $(document).on('click', '.rm[data-side]', function () {
    var side = $(this).data('side'), $rows = $('#' + side + 'Table tbody tr');
    if ($rows.length > 1) $(this).closest('tr').remove();
    else alert('At least one ' + side + ' line is required.');
  });
});
</script>
