{{-- (2026-12-05) proposal email to the client (ClientProposalController@send); the PDF is attached --}}
<!DOCTYPE html>
<html><body style="margin:0;background:#f4f5fa;font-family:Arial,Helvetica,sans-serif;color:#1f2937">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5fa;padding:24px 0"><tr><td align="center">
<table width="580" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e5e7f0">
  <tr><td style="background:#3730a3;color:#ffffff;padding:20px 26px;font-size:18px;font-weight:bold">{{ $company }}</td></tr>
  <tr><td style="padding:24px 26px;font-size:14px;line-height:1.6">
    <p style="margin:0 0 12px">Dear {{ $q->contactPerson->name ?? ($q->customer->name ?? 'Sir / Madam') }},</p>
    @if(trim((string) $body) !== '')
      <div style="margin:0 0 16px">{!! nl2br(e($body)) !!}</div>
    @else
      <p style="margin:0 0 16px">Please find attached our proposal {{ $q->quotation_no }}@if($q->valid_until), valid until {{ \Carbon\Carbon::parse($q->valid_until)->format('d F Y') }}@endif.</p>
    @endif
    <table cellpadding="0" cellspacing="0" style="margin:6px 0 20px"><tr><td style="background:#4f46e5;border-radius:10px">
      <a href="{{ $link }}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-weight:bold">View and accept the proposal</a>
    </td></tr></table>
    <p style="margin:0 0 16px;font-size:13px;color:#475569">The button opens your page with {{ $company }}, where you can read the proposal, accept or decline it, and follow your trademarks.</p>
    <p style="margin:0">Kind regards,<br>{{ $sender->name ?? '' }}<br>{{ $company }}</p>
  </td></tr>
  <tr><td style="padding:12px 26px;background:#fafbff;font-size:11px;color:#8a93a3;border-top:1px solid #eef0f6">{{ $company }}@if($store && $store->email) · {{ $store->email }}@endif @if($store && $store->contact_number) · {{ $store->contact_number }}@endif</td></tr>
</table>
<img src="{{ $pixel }}" width="1" height="1" alt="" style="display:block;border:0">
</td></tr></table>
</body></html>
