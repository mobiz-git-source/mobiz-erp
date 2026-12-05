<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
{{-- (2026-12-05) a task's report from the job type's template (JobWorkController@report), ready to print --}}
<title>{{ $title }} · {{ $job->job_number }}</title>
<style>
  * { box-sizing:border-box; }
  body { margin:0; background:#eef0f5; font-family:-apple-system, "Segoe UI", Roboto, Arial, sans-serif; color:#1f2937; }
  .bar { position:sticky; top:0; display:flex; gap:8px; justify-content:flex-end; padding:10px 16px; background:#fff; border-bottom:1px solid #e5e7f0; }
  .bar button, .bar a { height:34px; padding:0 14px; border-radius:9px; border:1px solid #d9dce8; background:#fff; font:inherit; font-size:.84rem; font-weight:600; cursor:pointer; color:#334155; text-decoration:none; display:inline-flex; align-items:center; }
  .bar .pri { background:#4f46e5; border-color:#4f46e5; color:#fff; }
  .page { max-width:820px; margin:20px auto; background:#fff; padding:44px 52px; box-shadow:0 10px 30px -20px rgba(30,27,58,.4); border-radius:6px; }
  .hd { display:flex; justify-content:space-between; align-items:flex-start; border-bottom:2px solid #312e81; padding-bottom:12px; margin-bottom:22px; }
  .hd b { font-size:1.1rem; color:#312e81; } .hd small { display:block; color:#64748b; font-size:.78rem; }
  h1 { font-size:1.25rem; margin:0 0 16px; }
  .body { font-size:.92rem; line-height:1.6; }
  .body table { border-collapse:collapse; width:100%; } .body td, .body th { border:1px solid #d9dce8; padding:6px 8px; }
  @media print { body { background:#fff; } .bar { display:none; } .page { box-shadow:none; margin:0; max-width:none; padding:0; } }
</style>
</head>
<body>
  <div class="bar"><a href="{{ route('jobs.work', $job->id) }}">Back to the job</a><button class="pri" onclick="window.print()">Print / PDF</button></div>
  <div class="page">
    <div class="hd"><div><b>{{ $store->invoice_company_name ?? $store->name ?? '' }}</b><small>{{ $store->address ?? '' }}</small></div><div style="text-align:right"><small>{{ $job->job_number }}</small><small>{{ now()->format('d M Y') }}</small></div></div>
    <h1>{{ $title }}</h1>
    <div class="body">{!! $content !!}</div>
  </div>
</body>
</html>
