{{-- (2026-11-16) Under Credit Days (#ce_credit_days): credit days run in whole calendar months after the
     invoice month - every 30 days is one month - and the invoice is due on the 1st of the month after them
     (same rule as the approval check, MobizErpController::creditDueDate). 90 days on 16-Nov -> Dec, Jan, Feb -> 01-Mar.
     Shows the due date of an invoice made today in #ceDue. --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
  var inp = document.getElementById('ce_credit_days'), el = document.getElementById('ceDue');
  if (!inp || !el) return;
  var mon = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  var f = function (x) { return ('0' + x.getDate()).slice(-2) + '-' + mon[x.getMonth()] + '-' + x.getFullYear(); };
  function hint() {
    var n = parseInt(inp.value, 10);
    if (!n || n < 1) { el.textContent = ''; return; }
    // the invoice month is not counted: the next m months are covered, due on the 1st after them (+ any extra days)
    var m = Math.floor(n / 30), d = n % 30, t = new Date(), covered = [];
    for (var i = 1; i <= m; i++) covered.push(mon[(t.getMonth() + i) % 12]);
    var due = new Date(t.getFullYear(), t.getMonth() + m + 1, 1 + d);
    var span = (m ? m + ' month' + (m > 1 ? 's' : '') + ' (' + covered.join(', ') + ')' : '') + (m && d ? ' + ' : '') + (d ? d + ' day' + (d > 1 ? 's' : '') : '');
    el.classList.toggle('warn', d !== 0);
    el.textContent = '= ' + span + ' · invoice today is due ' + f(due);
  }
  inp.addEventListener('input', hint); inp.addEventListener('change', hint);
  hint();
});
</script>
