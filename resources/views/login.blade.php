<!DOCTYPE html>
<html lang="en">
<head>
  {{-- (2026-11-16) modern sign-in. Same form (POST login: email = username, password), same store-logo
       memory (localStorage mobiz_store_logo) and the idle-timeout message from the layout. --}}
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in · Mobiz ERP</title>
  <link rel="icon" type="image/svg+xml" href="{{ url('admin/images/logo/mobiz-mark.svg') }}" />
  <link rel="alternate icon" href="{{ url('assets/logo/favicon.png') }}" />
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
  @include('partials.auth-style')
  <style>
    /* (2026-11-16) full-page sign-in: company logo on white (left), form (right) */
    html, body { height:100%; }
    .lg-page { min-height:100vh; display:grid; grid-template-columns:minmax(0, 1.15fr) minmax(420px, 1fr); }
    .lg-brand { position:relative; display:flex; align-items:center; justify-content:center; padding:56px 48px 90px; background:#fff; }
    .lg-store { width:100%; max-width:520px; aspect-ratio: 4 / 3; display:flex; align-items:center; justify-content:center; }
    .lg-store img { max-width:100%; max-height:100%; object-fit:contain; display:block; }
    .lg-powered { position:absolute; left:0; right:0; bottom:34px; display:flex; align-items:center; justify-content:center; gap:12px; font-size:.72rem; font-weight:700;
      letter-spacing:.09em; text-transform:uppercase; color:#9ca3af; }
    .lg-powered img { width:170px; height:auto; }
    .lg-side { position:relative; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:48px 56px; overflow:hidden;
      background: radial-gradient(520px 380px at 100% 0%, rgba(124,108,255,.28), transparent 65%),
                  radial-gradient(460px 360px at 0% 100%, rgba(237,31,52,.10), transparent 65%), #f3f4fb;
      border-left:1px solid #eceef5; }
    .lg-form { width:100%; max-width:400px; background:#fff; border:1px solid #e6e8f0; border-radius:22px; padding:38px 36px 30px; box-shadow:0 24px 60px rgba(30,27,75,.12); }
    .lg-form h1 { font-size:1.85rem; font-weight:800; letter-spacing:-.025em; margin-bottom:6px; color:#111827; }
    .lg-form .au-sub { margin-bottom:24px; }
    .lg-help { margin-top:16px; font-size:.8rem; color:#8a93a3; text-align:center; line-height:1.5; }
    .lg-caps { display:none; font-size:.78rem; color:#a86b0f; margin-top:6px; }
    .lg-secure { display:flex; align-items:center; justify-content:center; gap:6px; margin-top:12px; font-size:.74rem; color:#9ca3af; }
    .lg-secure svg { width:14px; height:14px; }
    .lg-foot { position:absolute; bottom:22px; left:0; right:0; text-align:center; font-size:.74rem; color:#9ca3af; }
    .lg-msgs { position:fixed; top:18px; left:50%; transform:translateX(-50%); z-index:50; width:min(460px, 92vw); }
    .lg-msgs .au-msg { box-shadow:0 10px 30px rgba(17,24,39,.12); }
    @media (max-width: 900px) {
      .lg-page { grid-template-columns:1fr; grid-template-rows:auto 1fr; }
      .lg-brand { padding:28px 24px 50px; }
      .lg-store { max-width:260px; aspect-ratio: 16 / 9; }
      .lg-powered { bottom:14px; } .lg-powered img { width:130px; }
      .lg-side { border-left:0; border-top:1px solid #eceef5; padding:28px 18px 60px; justify-content:flex-start; }
      .lg-form { padding:28px 22px 24px; border-radius:18px; }
      .lg-form h1 { font-size:1.5rem; }
    }
  </style>
</head>
<body>

  {{-- messages --}}
  <div class="lg-msgs" id="alertWrapper" @if (!($errors->any() || session('error') || session('status'))) style="display:none" @endif>
    @if ($errors->any())
      <div class="au-msg bad"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if (session('error'))
      <div class="au-msg bad">{{ session('error') }}</div>
    @endif
    @if (session('status'))
      <div class="au-msg ok">{{ session('status') }}</div>
    @endif
  </div>

  <div class="lg-page">
    <div class="lg-brand">
      <div class="lg-store"><img id="leftPanelLogo" src="{{ asset('admin/images/logo/login.jpeg') }}" alt="Company logo"></div>
      <div class="lg-powered">Powered by <img src="{{ url('admin/images/logo/mobizerp.svg') }}" alt="MobizERP"></div>
    </div>

    <div class="lg-side">
      <div class="lg-form">
        <h1>Welcome back</h1>
        <p class="au-sub">Sign in to your account to continue.</p>

        <form method="POST" action="{{ route('login') }}" id="lgForm">
          @csrf
          <div class="au-f">
            <label for="email">Username</label>
            <div class="au-in">@include('partials.auth-icon', ['i' => 'user'])<input type="text" id="email" name="email" placeholder="Enter your username" value="{{ old('email') }}" autocomplete="username" required autofocus></div>
          </div>
          <div class="au-f">
            <label for="password">Password</label>
            <div class="au-in">@include('partials.auth-icon', ['i' => 'lock'])<input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required><button type="button" class="au-eye" data-for="password" aria-label="Show password"></button></div>
            <div class="lg-caps" id="lgCaps">Caps Lock is on.</div>
          </div>
          <button type="submit" class="au-btn" id="lgBtn">Sign in</button>
        </form>
        <p class="lg-help">Forgot your password? Ask your system administrator to reset it.</p>
        <div class="lg-secure">@include('partials.auth-icon', ['i' => 'lock']) Secure sign-in</div>
      </div>
      <p class="lg-foot">&copy; {{ date('Y') }} Mobiz Technologies</p>
    </div>
  </div>

  {{-- store logo: the server passes $store after sign-in; it is remembered for the next visit --}}
  @php
    $storeLogo = isset($store) && $store->login_page_logo
      ? config('app.asset_base_url') . '/uploads/store/' . $store->login_page_logo
      : null;
  @endphp
  <script>
    (function () {
      var LS_KEY = 'mobiz_store_logo';
      var storeLogo = @json($storeLogo);
      var img = document.getElementById('leftPanelLogo');
      try {
        var cached = localStorage.getItem(LS_KEY);
        if (cached) img.src = cached;
        if (storeLogo) { img.src = storeLogo; localStorage.setItem(LS_KEY, storeLogo); }
      } catch (e) { if (storeLogo) img.src = storeLogo; }

      // Fresh form token just before sending: the page may have been open longer than the session,
      // or the user signed in / out in another tab (both make the token on this page stale -> 419).
      var form = document.getElementById('lgForm'), btn = document.getElementById('lgBtn'), sending = false;
      form.addEventListener('submit', function (e) {
        if (sending) { e.preventDefault(); return; }
        e.preventDefault(); sending = true; btn.disabled = true; btn.textContent = 'Signing in...';
        var done = function () { form.submit(); };
        try {
          fetch(@json(route('csrf.token')), { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (j) { if (j && j.token) form.querySelector('input[name=_token]').value = j.token; done(); })
            .catch(done);
        } catch (err) { done(); }
      });
      // the token is also renewed when the user comes back to a tab that was left open
      var opened = Date.now();
      document.addEventListener('visibilitychange', function () {
        if (document.visibilityState !== 'visible' || Date.now() - opened < 10 * 60 * 1000) return;
        opened = Date.now();
        fetch(@json(route('csrf.token')), { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); })
          .then(function (j) { if (j && j.token) form.querySelector('input[name=_token]').value = j.token; }).catch(function () {});
      });

      // Caps Lock hint
      var pw = document.getElementById('password'), caps = document.getElementById('lgCaps');
      ['keydown', 'keyup'].forEach(function (ev) {
        pw.addEventListener(ev, function (e) { if (e.getModifierState) caps.style.display = e.getModifierState('CapsLock') ? 'block' : 'none'; });
      });

      // idle-timeout message left by the layout before it sent the user here
      try {
        var msg = sessionStorage.getItem('idle_msg');
        if (msg) {
          sessionStorage.removeItem('idle_msg');
          var w = document.getElementById('alertWrapper');
          w.style.display = '';
          var d = document.createElement('div');
          d.className = 'au-msg bad';
          d.textContent = msg;
          w.appendChild(d);
          setTimeout(function () { d.style.transition = 'opacity .5s'; d.style.opacity = '0'; setTimeout(function () { d.remove(); }, 520); }, 7000);
        }
      } catch (e) {}
    })();
  </script>
  @include('partials.auth-eye')
</body>
</html>
