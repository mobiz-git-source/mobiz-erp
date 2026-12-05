{{-- (2026-12-05) renewal reminder to the client (App\Services\TrademarkRenewal::emailClient) --}}
<!DOCTYPE html>
<html><body style="margin:0;background:#f4f5fa;font-family:Arial,Helvetica,sans-serif;color:#1f2937">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5fa;padding:24px 0"><tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e5e7f0">
  <tr><td style="background:#3730a3;color:#ffffff;padding:20px 26px;font-size:18px;font-weight:bold">{{ $company }}</td></tr>
  <tr><td style="padding:24px 26px;font-size:14px;line-height:1.6">
    <p style="margin:0 0 12px">Dear {{ $t->customer->name ?? 'Sir / Madam' }},</p>
    <p style="margin:0 0 16px">The registration of your trademark below is due for renewal{{ $t->renewal_date ? ' on ' . $t->renewal_date->format('d F Y') : '' }}{{ $days === null ? '' : ($days > 0 ? ' (' . $days . ' days from today)' : ' and the date has passed') }}. Renewing on time keeps your mark protected for another {{ \App\Models\Trademark::TERM_YEARS }} years.</p>
    <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e7f0;border-radius:10px;margin-bottom:18px">
      <tr><td style="padding:14px 16px;background:#f5f3ff;border-radius:10px">
        <div style="font-size:18px;font-weight:bold;color:#312e81">{{ $t->trademark }}</div>
        <div style="font-size:13px;color:#475569;margin-top:4px">{{ collect([$t->classMaster ? 'Class ' . $t->classMaster->name : null, $t->country->name ?? null, $t->registration_no ? 'Reg. no ' . $t->registration_no : ($t->application_no ? 'Appl. no ' . $t->application_no : null)])->filter()->implode(' · ') }}</div>
      </td></tr>
    </table>
    <p style="margin:0 0 16px">Reply to this email or call us{{ $store && $store->contact_number ? ' on ' . $store->contact_number : '' }} and we will take care of the renewal for you.</p>
    <p style="margin:0">Kind regards,<br>{{ $company }}</p>
  </td></tr>
  <tr><td style="padding:12px 26px;background:#fafbff;font-size:11px;color:#8a93a3;border-top:1px solid #eef0f6">{{ $company }}@if($store && $store->email) · {{ $store->email }}@endif</td></tr>
</table>
</td></tr></table>
</body></html>
