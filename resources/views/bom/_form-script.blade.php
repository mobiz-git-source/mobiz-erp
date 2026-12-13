<script>
$(function () {
    const unitsUrl    = @json(route('get-units', '__ID__'));
    const bomUnitsUrl = @json(route('get-bom-units', '__ID__'));
    const optionsHtml = document.getElementById('productOptions').innerHTML;
    const $form = $('#bomForm');

    const s2 = ($el) => $el.select2({ width: '100%', placeholder: 'Select product', allowClear: true });

    // Fill a line's product select with the full list, keeping its current value.
    function hydrate($sel) {
        const v = $sel.val();
        $sel.html(optionsHtml).val(v || '');
        s2($sel);
    }

    s2($('#product_id'));
    $('.line-product').each(function () { hydrate($(this)); });

    const wc = () => $('#work_center option:selected');
    const isPacking = () => String(wc().data('packing')) === '1';
    const byRequired = () => String(wc().data('byreq')) === '1';

    function renumber() {
        ['compTable', 'byTable'].forEach(function (t) {
            const $rows = $('#' + t + ' tbody tr.line');
            $rows.each(function (i) { $(this).find('.ln').text(i + 1); });
            $('#' + t + ' tbody tr.empty').toggle($rows.length === 0);
            $('[data-count-for="' + t + '"]').text($rows.length ? '(' + $rows.length + ')' : '');
        });
    }

    // (2026-12-13) header quantity: the lines are for this many units; show each line per 1 unit
    const fmt = (n) => (Math.round(n * 10000) / 10000).toLocaleString(undefined, { maximumFractionDigits: 4 });
    function refreshPer() {
        const hq = parseFloat($('#bomQty').val());
        const unit = $('#unit').val() ? $('#unit option:selected').text().trim() : 'unit';
        const many = hq > 0 && hq !== 1;
        $('.qty-h').text(hq > 0 ? 'Qty for ' + fmt(hq) + ' ' + unit : 'Qty');
        $('#hqNote').html(hq > 0
            ? (many ? 'Component and by-product quantities are for <b>' + $('<i>').text(fmt(hq) + ' ' + unit).html() + '</b>. Productions scale them to the quantity produced.'
                    : 'Quantities are for <b>1 ' + $('<i>').text(unit).html() + '</b>. If a batch is easier to define (for example 50 KG), enter the batch size as the quantity made.')
            : '<span style="color:#b91c1c;">Enter the quantity made (above zero).</span>');
        $form.find('tr.line').each(function () {
            const q = parseFloat($(this).find('.qty').val());
            $(this).find('.per').text(many && q > 0 ? fmt(q / hq) + ' per 1 ' + unit : '');
        });
    }
    $('#bomQty').on('input', refreshPer);
    $form.on('input', '.qty', refreshPer);

    function refreshByReq() {
        const req = byRequired();
        $('#bySec').toggleClass('req', req);
        $('#byReqPill').toggle(req);
        const filled = $('#byTable select.line-product').filter(function () { return $(this).val(); }).length;
        $('#byReqNote').toggleClass('show', req && filled === 0);
    }

    function unitCheck() {
        const $u = $('#unit option:selected');
        let msg = '';
        if ($('#product_id').val() && !$('#work_center').val()) msg = 'Select the work center first — packing work centers allow packing units only.';
        else if (isPacking() && $u.val() && String($u.data('pack')) !== '1') msg = $u.text() + ' is not a packing unit. Pick a packing unit for this work center.';
        $('#unitNote').text(msg).toggleClass('show', !!msg);
        $('#packNote').toggleClass('show', isPacking());
    }

    // Header units: product's units, packing units only for a packing work center.
    function loadHeaderUnits() {
        const pid = $('#product_id').val();
        const keep = $('#unit').val();
        if (!pid) { $('#unit').html('<option value="">Select unit</option>'); unitCheck(); return; }
        $.get(bomUnitsUrl.replace('__ID__', pid), { is_packing: isPacking() ? 'YES' : 'NO' }, function (res) {
            const units = res.units || [];
            let html = '<option value="">' + (units.length ? 'Select unit' : 'No units set up') + '</option>';
            units.forEach(u => html += `<option value="${u.id}" data-pack="${u.is_packing_unit ? 1 : 0}">${$('<i>').text(u.name).html()}</option>`);
            $('#unit').html(html);
            if (keep && $('#unit option[value="' + keep + '"]').length) $('#unit').val(keep);
            else if (units.length === 1) $('#unit').val(units[0].id);
            unitCheck(); refreshPer();
        });
    }

    function loadLineUnits($row) {
        const pid = $row.find('.line-product').val();
        const $u = $row.find('.line-unit');
        const keep = $u.val();
        if (!pid) { $u.html('<option value="">Unit</option>'); return; }
        $.get(unitsUrl.replace('__ID__', pid), function (res) {
            const units = res.units || [];
            let html = '<option value="">' + (units.length ? 'Unit' : 'No units') + '</option>';
            units.forEach(u => html += `<option value="${u.id}">${$('<i>').text(u.name).html()}</option>`);
            $u.html(html);
            if (keep && $u.find('option[value="' + keep + '"]').length) $u.val(keep);
            else if (units.length === 1) $u.val(units[0].id);
        });
    }

    $('#product_id').on('change', loadHeaderUnits);
    $('#work_center').on('change', function () { loadHeaderUnits(); refreshByReq(); });
    $('#unit').on('change', function () { unitCheck(); refreshPer(); });

    $form.on('change', '.line-product', function () {
        loadLineUnits($(this).closest('tr'));
        refreshByReq();
    });

    $form.on('click', '.add-row', function () {
        const pfx = $(this).data('pfx'), $tb = $('#' + $(this).data('table') + ' tbody');
        const $row = $(`<tr class="line">
            <td class="ln"></td>
            <td><select name="${pfx}_product_id[]" class="form-control form-control-sm line-product"></select></td>
            <td><select name="${pfx}_unit[]" class="form-control form-control-sm line-unit"><option value="">Unit</option></select></td>
            <td><input type="number" step="any" min="0" name="${pfx}_quantity[]" class="form-control form-control-sm qty" value="1"><span class="per"></span></td>
            <td><button type="button" class="btn btn-sm btn-outline-danger btn-sm-icon remove-row" title="Remove"><i class="mdi mdi-close"></i></button></td>
        </tr>`);
        $tb.find('tr.empty').before($row);
        hydrate($row.find('.line-product'));
        renumber(); refreshPer();
        $row.find('.line-product').select2('open');
    });

    $form.on('click', '.remove-row', function () {
        const $row = $(this).closest('tr');
        $row.find('.line-product').select2('destroy');
        $row.remove();
        renumber(); refreshByReq();
    });

    // Quick checks before posting (the server checks everything again).
    $form.on('submit', function (e) {
        const problems = [];
        const out = $('#product_id').val();
        if (!out) problems.push('Select the product made.');
        if (!$('#work_center').val()) problems.push('Select the work center.');
        if (!$('#unit').val()) problems.push('Select the unit.');
        if (!(parseFloat($('#bomQty').val()) > 0)) problems.push('Enter the quantity made (above zero).');
        if (!$('#production_area').val()) problems.push('Select the production area.');

        let comps = 0;
        [['compTable', 'Component'], ['byTable', 'By-product']].forEach(function ([t, label]) {
            $('#' + t + ' tr.line').each(function (i) {
                const pid = $(this).find('.line-product').val();
                if (!pid) return;
                const qty = parseFloat($(this).find('.qty').val());
                if (pid === out) problems.push(`${label} line ${i + 1}: the product made can't be its own ${label.toLowerCase()}.`);
                if (!$(this).find('.line-unit').val()) problems.push(`${label} line ${i + 1}: select a unit.`);
                if (!(qty > 0)) problems.push(`${label} line ${i + 1}: enter a quantity above zero.`);
                if (t === 'compTable') comps++;
            });
        });
        if (!comps) problems.push('Add at least one component.');

        if (byRequired() && !$('#byTable select.line-product').filter(function () { return $(this).val(); }).length) {
            problems.push(`${wc().text().trim()} requires a by-product — add one in By-products.`);
            $('#bySec')[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        if (isPacking() && $('#unit').val() && String($('#unit option:selected').data('pack')) !== '1') {
            problems.push('This is a packing work center — pick a packing unit.');
        }

        if (problems.length) {
            e.preventDefault();
            alert(problems.join('\n'));
            return;
        }
        $('#bomSave').prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Saving…');
    });

    renumber(); refreshByReq(); unitCheck(); refreshPer();
    @if(empty($bom))
    if ($('#product_id').val()) loadHeaderUnits();
    @endif
});
</script>
