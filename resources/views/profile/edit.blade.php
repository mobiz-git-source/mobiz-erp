@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@profile_edit: own name + change password (account delete removed) --}}
@include('partials.mz-style')
<style>
  .pf-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:12px; align-items:start; }
  .pf-card { padding:18px 20px; }
  .pf-card h3 { margin:0 0 2px; font-size:.98rem; font-weight:800; color:var(--ink); }
  .pf-card .pf-sub { margin:0 0 14px; font-size:.8rem; color:var(--muted); }
  .pf-f { margin-bottom:12px; }
  .pf-f label { display:block; font-size:.66rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); margin-bottom:4px; }
  .pf-f input { width:100%; height:40px; border:1px solid var(--line); border-radius:9px; padding:0 12px; font-size:.88rem; background:#fff; color:var(--ink); }
  .pf-f input:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .pf-f input[readonly] { background:#f6f7fb; color:#5b6474; }
  .pf-f .pf-err { color:var(--bad); font-size:.76rem; margin-top:4px; }
  .pf-pw { position:relative; }
  .pf-pw input { padding-right:40px; }
  .pf-pw button { position:absolute; right:6px; top:50%; transform:translateY(-50%); border:0; background:none; color:#8a93a3; font-size:1.1rem; padding:4px; cursor:pointer; }
  .pf-acts { display:flex; justify-content:flex-end; gap:8px; padding-top:12px; margin-top:4px; border-top:1px solid var(--line); }
  .pf-btn { height:38px; padding:0 16px; border-radius:9px; border:0; background:var(--accent); color:#fff; font-weight:700; font-size:.84rem; cursor:pointer; }
  .pf-btn:disabled { opacity:.6; cursor:default; }
  .pf-who { display:flex; align-items:center; gap:12px; margin-bottom:14px; }
  .pf-av { width:48px; height:48px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#4f46e5,#7c6cff); color:#fff; font-weight:800; }
  .pf-who b { display:block; font-size:.95rem; } .pf-who small { color:var(--muted); font-size:.78rem; }
  .pf-hint { font-size:.74rem; color:var(--muted); margin-top:4px; }
</style>
@php
  $pfInitials = collect(preg_split('/\s+/', trim($user->name ?? '')))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>My profile</h1><p>Your name and password</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => url('dashboard')])</div>
      </div>

      @if (session('status') === 'profile-updated')
        <div class="mz-alert ok">Your name is saved.</div>
      @elseif (session('status') === 'password-updated')
        <div class="mz-alert ok">Your password is changed. Use the new password next time you sign in.</div>
      @endif

      <div class="pf-grid">
        <div class="mz-card pf-card">
          <h3>Profile</h3>
          <p class="pf-sub">The name shown in the top bar and on documents you create.</p>
          <div class="pf-who">
            <span class="pf-av">{{ $pfInitials }}</span>
            <span><b>{{ $user->name }}</b><small>Username: {{ $user->email }}</small></span>
          </div>
          <form method="POST" action="{{ route('profile.update') }}" id="pfName">
            @csrf
            @method('PATCH')
            <div class="pf-f">
              <label for="pf_name">Name</label>
              <input type="text" id="pf_name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
              @error('name')<div class="pf-err">{{ $message }}</div>@enderror
            </div>
            <div class="pf-f">
              <label for="pf_user">Username</label>
              <input type="text" id="pf_user" value="{{ $user->email }}" readonly>
              <div class="pf-hint">The username is changed by an administrator from the Users screen.</div>
            </div>
            <div class="pf-acts"><button type="submit" class="pf-btn">Save name</button></div>
          </form>
        </div>

        <div class="mz-card pf-card">
          <h3>Change password</h3>
          <p class="pf-sub">Enter your current password, then the new one twice.</p>
          <form method="POST" action="{{ route('password.update') }}" id="pfPass" autocomplete="off">
            @csrf
            @method('PUT')
            <div class="pf-f">
              <label for="current_password">Current password</label>
              <div class="pf-pw"><input type="password" id="current_password" name="current_password" required autocomplete="current-password"><button type="button" data-eye="current_password" aria-label="Show password"><i class="mdi mdi-eye-outline"></i></button></div>
              @error('current_password', 'updatePassword')<div class="pf-err">{{ $message }}</div>@enderror
            </div>
            <div class="pf-f">
              <label for="password">New password</label>
              <div class="pf-pw"><input type="password" id="password" name="password" required autocomplete="new-password"><button type="button" data-eye="password" aria-label="Show password"><i class="mdi mdi-eye-outline"></i></button></div>
              <div class="pf-hint">At least 8 characters.</div>
              @error('password', 'updatePassword')<div class="pf-err">{{ $message }}</div>@enderror
            </div>
            <div class="pf-f">
              <label for="password_confirmation">Repeat new password</label>
              <div class="pf-pw"><input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"><button type="button" data-eye="password_confirmation" aria-label="Show password"><i class="mdi mdi-eye-outline"></i></button></div>
              <div class="pf-err" id="pfMismatch" style="display:none">The two new passwords are not the same.</div>
              @error('password_confirmation', 'updatePassword')<div class="pf-err">{{ $message }}</div>@enderror
            </div>
            <div class="pf-acts"><button type="submit" class="pf-btn" id="pfPassBtn">Change password</button></div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  document.querySelectorAll('[data-eye]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = document.getElementById(b.getAttribute('data-eye'));
      var show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.innerHTML = show ? '<i class="mdi mdi-eye-off-outline"></i>' : '<i class="mdi mdi-eye-outline"></i>';
    });
  });
  var f = document.getElementById('pfPass'), p = document.getElementById('password'), c = document.getElementById('password_confirmation'), m = document.getElementById('pfMismatch');
  function chk() { var bad = c.value !== '' && p.value !== c.value; m.style.display = bad ? '' : 'none'; return !bad; }
  p.addEventListener('input', chk); c.addEventListener('input', chk);
  f.addEventListener('submit', function (e) { if (!chk()) { e.preventDefault(); return; } document.getElementById('pfPassBtn').disabled = true; });
  document.getElementById('pfName').addEventListener('submit', function () { this.querySelector('button').disabled = true; });
})();
</script>
@endsection
