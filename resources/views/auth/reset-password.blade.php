@extends('layouts.auth')
@section('title', 'Choose a new password · Mobiz ERP')
@section('content')
{{-- (2026-11-16) modern; same form (POST password.store: token, email, password, password_confirmation) --}}
  <h1>Choose a new password</h1>
  <p class="au-sub">Type your new password twice.</p>

  <form method="POST" action="{{ route('password.store') }}" data-once>
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <div class="au-f">
      <label for="email">Email</label>
      <div class="au-in">@include('partials.auth-icon', ['i' => 'mail'])<input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username"></div>
      @error('email')<div class="au-err">{{ $message }}</div>@enderror
    </div>
    <div class="au-f">
      <label for="password">New password</label>
      <div class="au-in">@include('partials.auth-icon', ['i' => 'lock'])<input id="password" type="password" name="password" required autofocus autocomplete="new-password"><button type="button" class="au-eye" data-for="password" aria-label="Show password"></button></div>
      @error('password')<div class="au-err">{{ $message }}</div>@enderror
    </div>
    <div class="au-f">
      <label for="password_confirmation">Repeat new password</label>
      <div class="au-in">@include('partials.auth-icon', ['i' => 'lock'])<input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"><button type="button" class="au-eye" data-for="password_confirmation" aria-label="Show password"></button></div>
      @error('password_confirmation')<div class="au-err">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="au-btn" data-busy="Saving...">Save new password</button>
  </form>
  <div class="au-center-text"><a class="au-link" href="{{ route('login') }}">&larr; Back to sign in</a></div>
@endsection
