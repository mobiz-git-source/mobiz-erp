@extends('layouts.auth')
@section('title', 'Confirm password · Mobiz ERP')
@section('content')
{{-- (2026-11-16) modern; same form (POST password.confirm, field "password") --}}
  <h1>Confirm your password</h1>
  <p class="au-sub">This is a protected area. Please enter your password to continue.</p>

  <form method="POST" action="{{ route('password.confirm') }}" data-once>
    @csrf
    <div class="au-f">
      <label for="password">Password</label>
      <div class="au-in">@include('partials.auth-icon', ['i' => 'lock'])<input id="password" type="password" name="password" required autofocus autocomplete="current-password"><button type="button" class="au-eye" data-for="password" aria-label="Show password"></button></div>
      @error('password')<div class="au-err">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="au-btn" data-busy="Checking...">Confirm</button>
  </form>
@endsection
