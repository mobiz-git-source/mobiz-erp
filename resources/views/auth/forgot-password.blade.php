@extends('layouts.auth')
@section('title', 'Forgot password · Mobiz ERP')
@section('content')
{{-- (2026-11-16) modern; same form (POST password.email, field "email") --}}
  <h1>Forgot your password?</h1>
  <p class="au-sub">Enter the email address of your account and we will send you a link to choose a new password.</p>

  @if (session('status'))
    <div class="au-msg ok">{{ session('status') }}</div>
  @endif

  <form method="POST" action="{{ route('password.email') }}" data-once>
    @csrf
    <div class="au-f">
      <label for="email">Email</label>
      <div class="au-in">@include('partials.auth-icon', ['i' => 'mail'])<input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
      @error('email')<div class="au-err">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="au-btn" data-busy="Sending...">Email me a reset link</button>
  </form>
  <div class="au-center-text"><a class="au-link" href="{{ route('login') }}">&larr; Back to sign in</a></div>
@endsection
