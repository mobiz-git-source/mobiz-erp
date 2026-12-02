{{-- (2026-11-16) show / hide password buttons (.au-eye[data-for]) and one-click submit guard --}}
<script>
  (function () {
    var OPEN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>';
    var SHUT = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>';
    document.querySelectorAll('.au-eye[data-for]').forEach(function (b) {
      b.innerHTML = OPEN;
      b.addEventListener('click', function () {
        var i = document.getElementById(b.getAttribute('data-for'));
        var show = i.type === 'password';
        i.type = show ? 'text' : 'password';
        b.innerHTML = show ? SHUT : OPEN;
        b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      });
    });
    document.querySelectorAll('form[data-once]').forEach(function (f) {
      f.addEventListener('submit', function () { var b = f.querySelector('button[type=submit]'); if (b) { b.disabled = true; b.textContent = b.getAttribute('data-busy') || 'Please wait...'; } });
    });
  })();
</script>
