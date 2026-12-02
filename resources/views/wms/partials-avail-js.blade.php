{{-- Availability-driven pickers for palletization / delivery forms (2026-11-12). Needs $avail from wms_availForForms(). --}}
<script>
window.WMS_AVAIL = @json($avail);
/* Fill an order <select> with the orders that still have something to go out. */
window.wmsOrderOptions = function (sel, keep) {
  var v = keep || sel.value, h = '<option value="">-- Select order --</option>';
  Object.keys(WMS_AVAIL).forEach(function (id) { h += '<option value="' + id + '" data-doc="' + WMS_AVAIL[id].doc + '" data-no="' + WMS_AVAIL[id].doc + '">' + WMS_AVAIL[id].doc + '</option>'; });
  sel.innerHTML = h; if (v) sel.value = v;
};
/* Build the reference select for a row: type = carton | item | pallet; field = input name for the reference. */
window.wmsRefSelect = function (orderId, type, field) {
  var list = ((WMS_AVAIL[orderId] || {})[type]) || [];
  var h = '<select name="' + field + '" class="form-control referenceSelect wmsRef" required><option value="">' +
    (list.length ? '-- Select --' : (orderId ? 'Nothing available' : 'Select the order first')) + '</option>';
  list.forEach(function (o) { h += '<option value="' + String(o.v).replace(/"/g, '&quot;') + '" data-max="' + o.max + '">' + o.l + '</option>'; });
  return h + '</select>';
};
</script>
