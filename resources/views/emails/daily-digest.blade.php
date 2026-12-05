{{-- (2026-12-05) morning digest (jobs:daily-digest): a person's tasks, or for managers the team and expiring documents --}}
@php
    $row = fn ($t, $tag, $color) => '<tr><td style="padding:7px 0;border-bottom:1px solid #f0f1f6;font-size:13px"><b>' . e($t->task_name) . '</b><br><span style="color:#64748b;font-size:12px">'
        . e(collect([$t->job_number, $t->trademark, $t->customer, $t->stage])->filter()->implode(' · ')) . '</span></td><td style="padding:7px 0;border-bottom:1px solid #f0f1f6;text-align:right;white-space:nowrap;font-size:12px;color:' . $color . ';font-weight:bold">' . $tag . '</td></tr>';
@endphp
<!DOCTYPE html>
<html><body style="margin:0;background:#f4f5fa;font-family:Arial,Helvetica,sans-serif;color:#1f2937">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5fa;padding:24px 0"><tr><td align="center">
<table width="580" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e5e7f0">
  <tr><td style="background:#3730a3;color:#ffffff;padding:18px 26px;font-size:16px;font-weight:bold">{{ $company }} · {{ now()->format('l, d M') }}</td></tr>
  <tr><td style="padding:20px 26px;font-size:14px;line-height:1.55">
    <p style="margin:0 0 14px">Good morning {{ $name }},</p>
    @if($late->count())<h3 style="margin:14px 0 4px;font-size:13px;color:#c2362f">Overdue ({{ $late->count() }})</h3><table width="100%" cellpadding="0" cellspacing="0">@foreach($late as $t){!! $row($t, $t->late_days . ' day' . ($t->late_days === 1 ? '' : 's') . ' late', '#c2362f') !!}@endforeach</table>@endif
    @if($today->count())<h3 style="margin:14px 0 4px;font-size:13px;color:#a86b0f">Due today ({{ $today->count() }})</h3><table width="100%" cellpadding="0" cellspacing="0">@foreach($today as $t){!! $row($t, 'today', '#a86b0f') !!}@endforeach</table>@endif
    @if($run->count())<h3 style="margin:14px 0 4px;font-size:13px;color:#4338ca">In progress ({{ $run->count() }})</h3><table width="100%" cellpadding="0" cellspacing="0">@foreach($run->take(15) as $t){!! $row($t, $t->due_text ? 'due ' . $t->due_text : '', '#4338ca') !!}@endforeach</table>@endif
    @if($team && $team->count())
      <h3 style="margin:14px 0 4px;font-size:13px;color:#c2362f">Overdue tasks by person</h3>
      <table width="100%" cellpadding="0" cellspacing="0">@foreach($team as $p)<tr><td style="padding:6px 0;border-bottom:1px solid #f0f1f6;font-size:13px">{{ $p->name }}</td><td style="padding:6px 0;border-bottom:1px solid #f0f1f6;text-align:right;font-size:13px"><b>{{ $p->n }}</b> <span style="color:#64748b;font-size:12px">(oldest {{ $p->oldest }} day{{ $p->oldest === 1 ? '' : 's' }})</span></td></tr>@endforeach</table>
    @endif
    @if($docs->count())
      <h3 style="margin:14px 0 4px;font-size:13px;color:#a86b0f">Documents expiring</h3>
      <table width="100%" cellpadding="0" cellspacing="0">@foreach($docs as $d)<tr><td style="padding:6px 0;border-bottom:1px solid #f0f1f6;font-size:13px"><b>{{ $d->name }}</b><br><span style="color:#64748b;font-size:12px">{{ collect([$d->what, $d->customer])->filter()->implode(' · ') }}</span></td><td style="padding:6px 0;border-bottom:1px solid #f0f1f6;text-align:right;white-space:nowrap;font-size:12px;font-weight:bold;color:{{ $d->days < 0 ? '#c2362f' : '#a86b0f' }}">{{ $d->days < 0 ? 'expired ' . abs($d->days) . 'd ago' : ($d->days === 0 ? 'expires today' : 'in ' . $d->days . ' days') }}<br><span style="font-weight:normal;color:#64748b">{{ \Carbon\Carbon::parse($d->expiry_date)->format('d M Y') }}</span></td></tr>@endforeach</table>
    @endif
    <table cellpadding="0" cellspacing="0" style="margin:20px 0 4px"><tr><td style="background:#4f46e5;border-radius:10px"><a href="{{ $url }}/{{ $team !== null ? 'jobs-dashboard' : 'task-list' }}" style="display:inline-block;padding:11px 20px;color:#ffffff;text-decoration:none;font-weight:bold">{{ $team !== null ? 'Open the dashboard' : 'Open my tasks' }}</a></td></tr></table>
  </td></tr>
</table>
</td></tr></table>
</body></html>
