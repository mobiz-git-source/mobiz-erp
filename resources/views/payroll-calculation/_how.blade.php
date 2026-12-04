{{-- (2026-12-04) "How" under a payroll line: a toggle that opens the calculation / source of the amount.
     $how = [[label, text], ...]; nothing when empty. --}}
@once
<style>
  .pr-how-btn { display:inline-flex; align-items:center; gap:3px; margin-top:3px; padding:0; border:0; background:none; color:#4f46e5; font-size:.72rem; font-weight:600; cursor:pointer; }
  .pr-how-btn:hover { text-decoration:underline; }
  .pr-how-btn i { font-size:.85rem; transition:transform .15s; }
  .pr-how-btn.open i { transform:rotate(90deg); }
  .pr-how { display:none; margin-top:5px; padding:7px 9px; border-radius:8px; background:#f7f7ff; border:1px solid #e4e6fb; font-size:.74rem; line-height:1.45; }
  .pr-how.open { display:block; }
  .pr-how table { width:100%; border-collapse:collapse; }
  .pr-how td { padding:2px 0; vertical-align:top; }
  .pr-how td:first-child { color:#64748b; white-space:nowrap; padding-right:10px; width:1%; }
  .pr-how tr:last-child td { font-weight:700; color:#1f2937; border-top:1px dashed #d7daf3; padding-top:4px; }
</style>
<script>
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.pr-how-btn');
    if (!b) return;
    e.preventDefault();
    var box = b.nextElementSibling, open = !box.classList.contains('open');
    box.classList.toggle('open', open); b.classList.toggle('open', open);
    b.querySelector('span').textContent = open ? 'Hide' : 'How is this worked out?';
  });
  // "Show all workings" in the title bar
  document.addEventListener('click', function (e) {
    var all = e.target.closest('#prHowAll');
    if (!all) return;
    var open = !all.classList.contains('open');
    all.classList.toggle('open', open);
    all.querySelector('span').textContent = open ? 'Hide all workings' : 'Show all workings';
    document.querySelectorAll('.pr-how-btn').forEach(function (b) {
      b.nextElementSibling.classList.toggle('open', open); b.classList.toggle('open', open);
      b.querySelector('span').textContent = open ? 'Hide' : 'How is this worked out?';
    });
  });
</script>
@endonce
@if(!empty($how))
  <button type="button" class="pr-how-btn"><i class="mdi mdi-chevron-right"></i><span>How is this worked out?</span></button>
  <div class="pr-how"><table>@foreach($how as $h)<tr><td>{{ $h[0] }}</td><td>{{ $h[1] }}</td></tr>@endforeach</table></div>
@endif
