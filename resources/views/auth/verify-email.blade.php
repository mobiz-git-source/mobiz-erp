@extends('layouts.auth')
@section('title', 'Verify email · Mobiz ERP')
@section('content')
{{-- (2026-11-16) modern; same forms (POST verification.send, POST logout) --}}
  <h1>Verify your email</h1>
  <p class="au-sub">Before you continue, please open the link we emailed to you. If it did not arrive, we can send another one.</p>

  @if (session('status') == 'verification-link-sent')
    <div class="au-msg ok">A new verification link has been sent to your email address.</div>
  @endif

  <form method="POST" action="{{ route('verification.send') }}" data-once>
    @csrf
    <button type="submit" class="au-btn" data-busy="Sending...">Send the link again</button>
  </form>
  <form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="au-btn ghost">Sign out</button>
  </form>
@endsection
