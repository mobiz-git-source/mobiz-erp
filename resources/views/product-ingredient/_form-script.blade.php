<script>if (!(window.jQuery && jQuery.fn.select2)) document.write('<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"><\/script>');</script>
<script>
$(function () {
    if ($.fn.select2) $('#ingProduct').select2({ placeholder: 'Select product', width: '100%' });
    var clean = function (t) { return $.trim(String(t || '').replace(/\s+/g, ' ')); };
    function grow(t) { t.style.height = 'auto'; t.style.height = Math.max(110, t.scrollHeight + 2) + 'px'; }
    function count(t) { $(t).siblings('.ing-count').text((t.value || '').length + ' / 2000'); }
    function preview() {
        $('#pvEn').text(clean($('#ingMain .ing-en').val()) || '—');
        $('#pvAr').text(clean($('#ingMain .ing-ar').val()) || '—');
        $('#pvNet').text(clean($('#ingNet').val()) || '—');
    }
    $(document).on('input', '#ingMain textarea', function () { grow(this); count(this); preview(); });
    $('#ingNet').on('input', preview);
    // copy an extra (duplicate) record's text into the form
    $(document).on('click', '.ing-use', function () {
        var b = $(this);
        $('#ingMain .ing-en').val(b.data('en'));
        $('#ingMain .ing-ar').val(b.data('ar'));
        if (b.data('net')) $('#ingNet').val(b.data('net'));
        $('#ingMain textarea').each(function () { grow(this); count(this); });
        preview();
        $('html, body').animate({ scrollTop: $('#ingMain').offset().top - 90 }, 200);
    });
    $('#ingForm').on('submit', function () {
        if ($('.ing-extra').length && !confirm('Save? The ' + $('.ing-extra').length + ' extra ingredient record(s) of this product will be deleted.')) return false;
        $('#ingSave').prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Saving…');
    });
    $('#ingMain textarea').each(function () { grow(this); count(this); });
    preview();
});
</script>
