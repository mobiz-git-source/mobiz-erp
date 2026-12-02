{{-- (2026-11-17) shown for a short document link (/s/...) that has expired or does not exist. No login, no menu. --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>{{ $title ?? 'Link expired' }}</title>
  <style>
    body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; background:#f3f4f8; font:15px/1.55 'Segoe UI', Arial, sans-serif; color:#1f2937; padding:20px; box-sizing:border-box; }
    .card { max-width:420px; background:#fff; border:1px solid #e5e7eb; border-radius:16px; padding:32px 28px; text-align:center; box-shadow:0 18px 44px rgba(17,24,39,.08); }
    .ic { width:56px; height:56px; margin:0 auto 14px; border-radius:50%; background:#eef2ff; color:#4f46e5; display:flex; align-items:center; justify-content:center; font-size:26px; font-weight:800; }
    h1 { font-size:20px; margin:0 0 8px; }
    p { margin:0; color:#6b7280; }
  </style>
</head>
<body>
  <div class="card">
    <div class="ic">!</div>
    <h1>{{ $title ?? 'This link has expired' }}</h1>
    <p>{{ $msg ?? 'Document links work for 30 days. Please ask the sender for a new link.' }}</p>
  </div>
</body>
</html>
