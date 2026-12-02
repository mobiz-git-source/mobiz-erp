{{-- (2026-12-01) Cloud subscription alert after login, from the company's subscription end date:
     state "expiring" (7 days or less left) and "expired" (ended, access still allowed) -> Continue to the ERP;
     "blocked" (ended, access not allowed) -> signed out. The company's own note (Admin > company > Alert) is shown
     under it, unless it is an old hand-typed subscription message (those had a fixed date). --}}
@php
  $state = $state ?? 'expired';
  $endTxt = $end ? $end->format('d M Y') : '—';
  $note = trim((string) ($store->description ?? ''));
  if ($note !== '' && preg_match('/subscription|expire|renew/i', $note)) $note = '';
  $logo = !empty($store->logo) && $store->logo !== 'default.jpg' ? config('app.asset_base_url') . '/uploads/store/' . $store->logo : null;
  $title = ['expiring' => 'Subscription renewal due', 'expired' => 'Subscription has expired', 'blocked' => 'Access paused'][$state];
  $tone = $state === 'expiring' ? 'amber' : 'red';
  $left = $daysLeft ?? null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }}</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
           font-family: -apple-system, 'Segoe UI', Inter, Roboto, Arial, sans-serif; color: #111827;
           background: radial-gradient(900px 600px at 15% 10%, #e0e7ff 0%, transparent 60%), radial-gradient(800px 600px at 90% 90%, #fde68a33 0%, transparent 60%), #f5f6fb; }
    .card { width: 100%; max-width: 470px; background: #fff; border-radius: 22px; box-shadow: 0 24px 60px rgba(30, 27, 75, .14); overflow: hidden; }
    .top { padding: 26px 28px 22px; display: flex; align-items: center; gap: 14px; border-bottom: 1px solid #eef0f6; }
    .top img { max-height: 42px; max-width: 160px; object-fit: contain; }
    .top .co { font-weight: 700; font-size: 15px; }
    .top .co small { display: block; font-weight: 500; font-size: 12px; color: #6b7280; }
    .body { padding: 26px 28px 8px; text-align: center; }
    .ic { width: 64px; height: 64px; border-radius: 18px; margin: 0 auto 14px; display: flex; align-items: center; justify-content: center; font-size: 30px; }
    .amber .ic { background: #fef3c7; } .red .ic { background: #fee2e2; }
    h1 { margin: 0 0 8px; font-size: 21px; font-weight: 800; letter-spacing: -.01em; }
    .lead { margin: 0; color: #4b5563; font-size: 15px; line-height: 1.55; }
    .date { margin: 18px auto 6px; display: inline-flex; align-items: center; gap: 12px; padding: 12px 18px; border-radius: 14px; }
    .amber .date { background: #fffbeb; border: 1px solid #fde68a; } .red .date { background: #fef2f2; border: 1px solid #fecaca; }
    .date b { font-size: 18px; } .date span { font-size: 12px; color: #6b7280; text-align: left; line-height: 1.3; }
    .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 800; }
    .amber .pill { background: #f59e0b; color: #fff; } .red .pill { background: #dc2626; color: #fff; }
    .note { margin: 16px 0 0; padding: 12px 14px; background: #f8f9fc; border-radius: 12px; font-size: 13.5px; color: #374151; text-align: left; white-space: pre-line; }
    .foot { padding: 20px 28px 26px; display: flex; flex-direction: column; gap: 10px; }
    .btn { display: block; text-align: center; text-decoration: none; padding: 13px 16px; border-radius: 12px; font-weight: 800; font-size: 15px; }
    .btn.pri { background: linear-gradient(120deg, #4338ca, #6366f1); color: #fff; box-shadow: 0 8px 20px rgba(79, 70, 229, .28); }
    .btn.sec { color: #4b5563; background: #f3f4f8; }
    .small { text-align: center; font-size: 12.5px; color: #6b7280; }
  </style>
</head>
<body>
  <div class="card {{ $tone }}">
    <div class="top">
      @if($logo)<img src="{{ $logo }}" alt="">@endif
      <div class="co">{{ $store ? ($store->display_store_name ?: $store->name) : 'Mobiz ERP' }}<small>Cloud subscription</small></div>
    </div>
    <div class="body">
      <div class="ic">{{ $state === 'expiring' ? '⏳' : '⚠️' }}</div>
      <h1>{{ $title }}</h1>
      @if($state === 'expiring')
        <p class="lead">Your cloud subscription expires on <b>{{ $endTxt }}</b>. Please renew to ensure uninterrupted service.</p>
      @elseif($state === 'expired')
        <p class="lead">Your cloud subscription expired on <b>{{ $endTxt }}</b>. Access is still open for now. Please renew as soon as possible to avoid interruption.</p>
      @else
        <p class="lead">Your cloud subscription expired on <b>{{ $endTxt }}</b> and access has been paused. Please contact Mobiz to renew.</p>
      @endif
      <div class="date">
        <b>{{ $endTxt }}</b>
        <span>@if($left !== null && $left > 0)<span class="pill">{{ $left }} {{ $left === 1 ? 'day' : 'days' }} left</span>@elseif($left === 0)<span class="pill">ends today</span>@elseif($left !== null)<span class="pill">{{ abs($left) }} {{ abs($left) === 1 ? 'day' : 'days' }} ago</span>@endif<br>subscription end date</span>
      </div>
      @if($note !== '')<div class="note">{{ $note }}</div>@endif
    </div>
    <div class="foot">
      @if($state === 'blocked')
        <a class="btn sec" href="{{ url('/') }}">Back to login</a>
        <div class="small">You have been signed out.</div>
      @else
        <a class="btn pri" href="{{ $next ?? url('dashboard') }}">Continue to the ERP</a>
        <div class="small">To renew, contact Mobiz Technologies.</div>
      @endif
    </div>
  </div>
</body>
</html>
