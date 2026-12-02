{{-- ✅ (2026-10-22) POS: alert when a cash / bill-to-bill customer with an
     outstanding is selected. The save is blocked on the server as well.
     resources/views/partials/customer-outstanding-check.blade.php
     Include in the POS create page, after jQuery:
         @include('partials.customer-outstanding-check')
     Watches the #customer_id select.
     (2026-11-06) also fills #posCustomerAging, when the page has it, with the
     credit customer's ageing (partials.customer-aging, built by the server). --}}
<script>
(function () {
    var url = "{{ route('customer.outstanding.check') }}";
    var blockedMsg = null, seq = 0;
    function agingBox() { return $('#posCustomerAging'); }
    function warn(msg) {
        if (window.Swal) { Swal.fire({ icon: 'warning', title: 'Outstanding', text: msg }); }
        else { alert(msg); }
    }
    $(document).on('change', '#customer_id', function () {
        var id = $(this).val(), my = ++seq;
        blockedMsg = null;
        agingBox().empty();
        if (!id) return;
        $.getJSON(url, { customer_id: id }).done(function (res) {
            if (my !== seq) return; // a later customer was picked meanwhile
            if (res && res.aging && res.aging.html && $('#sale_to').val() !== 'employee') agingBox().html(res.aging.html);
            if (res && res.blocked) { blockedMsg = res.message; warn(res.message); }
            else if (res && res.credit) {
                // credit customer over limit / days: a credit sale will need management approval
                var m = res.credit + ' A credit sale will need management approval.';
                if (window.Swal) { Swal.fire({ icon: 'info', title: 'Credit check', text: m }); } else { alert(m); }
            }
        });
    });
    // employee sale: no customer ageing
    $(document).on('change', '#sale_to', function () { if ($(this).val() === 'employee') { seq++; agingBox().empty(); } });
    // a customer already selected when the page opens (e.g. after a failed save)
    // - ageing only, without repeating the pop-ups
    $(function () {
        var id = $('#customer_id').val();
        if (!id || $('#sale_to').val() === 'employee') return;
        var my = ++seq;
        $.getJSON(url, { customer_id: id }).done(function (res) {
            if (my !== seq) return;
            if (res && res.blocked) blockedMsg = res.message;
            if (res && res.aging && res.aging.html) agingBox().html(res.aging.html);
        });
    });
    // stop the save early; the server refuses it anyway
    $(document).on('submit', 'form', function (e) {
        if (!blockedMsg || !$(this).find('#customer_id').length) return;
        if ($('#customer_field_wrapper').length && !$('#customer_field_wrapper').is(':visible')) return; // employee sale
        e.preventDefault();
        e.stopImmediatePropagation();
        // the page's own handler may already have set the button to "Submitting..."
        var $b = $('#submitBtn');
        $b.prop('disabled', false);
        if ($b.data('idle-html')) { $b.html($b.data('idle-html')); }
        warn(blockedMsg);
    });
})();
</script>
