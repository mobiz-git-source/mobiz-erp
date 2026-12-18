{{--
  (2026-12-18) Purchase lines: number columns narrower, Description wider, and its full text on hover.
  $cols: column widths (%) in order, e.g. [24, 8, 6, 8, 8, 7, 9, 22, 6, 2]; $desc: position (1-based) of Description.
--}}
<style>
  #componentTable { table-layout:fixed; }
  @foreach($cols as $i => $w)
  #componentTable > thead > tr > :nth-child({{ $i + 1 }}), #componentTable > tbody > tr > td:nth-child({{ $i + 1 }}) { width:{{ $w }}% !important; }
  @endforeach
  #componentTable input.description { text-overflow:ellipsis; }
  #componentTable .text-end input, #componentTable input.text-end { padding-left:4px; padding-right:6px; }
</style>
<script>
(function () {
  function tip(el) { el.title = el.value || ''; }
  $(document).on('input change', '#componentTable input.description', function () { tip(this); });
  $(document).on('mouseenter focus', '#componentTable input.description', function () { tip(this); });
  $(function () { $('#componentTable input.description').each(function () { tip(this); }); });
})();
</script>
