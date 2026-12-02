{{-- (2026-11-17) email sent from the Email button on a document print (MobizErpController@printShare_mail) --}}
@php $dn = fn ($s) => html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5); @endphp
<!DOCTYPE html>
<html>
<body style="margin:0;padding:0;background:#f3f4f8;font-family:'Segoe UI',Arial,sans-serif;color:#1f2937">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f8;padding:24px 12px">
    <tr><td align="center">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb">
        <tr><td style="background:#4f46e5;padding:18px 24px;color:#ffffff">
          <div style="font-size:18px;font-weight:800">{{ $company }}</div>
          <div style="font-size:12px;opacity:.85;margin-top:2px">{{ $title }} {{ $record->invoice_no }}</div>
        </td></tr>
        <tr><td style="padding:22px 24px 6px;font-size:14px;line-height:1.6">{!! nl2br(e($body)) !!}</td></tr>
        <tr><td style="padding:10px 24px">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e7eb;border-radius:10px">
            <tr>
              <td style="padding:10px 14px;font-size:12px;color:#6b7280">{{ $title }}</td>
              <td style="padding:10px 14px;font-size:13px;font-weight:700;text-align:right">{{ $record->invoice_no }}</td>
            </tr>
            <tr>
              <td style="padding:10px 14px;font-size:12px;color:#6b7280;border-top:1px solid #f1f2f6">Date</td>
              <td style="padding:10px 14px;font-size:13px;font-weight:700;text-align:right;border-top:1px solid #f1f2f6">{{ sys_date($record->in_date) }}</td>
            </tr>
            @if($party)
            <tr>
              <td style="padding:10px 14px;font-size:12px;color:#6b7280;border-top:1px solid #f1f2f6">For</td>
              <td style="padding:10px 14px;font-size:13px;font-weight:700;text-align:right;border-top:1px solid #f1f2f6">{{ $dn($party->name) }}</td>
            </tr>
            @endif
            @if(($amount ?? null) !== null)
            <tr>
              <td style="padding:12px 14px;font-size:13px;font-weight:700;background:#eef2ff;color:#3730a3;border-top:1px solid #e0e7ff">{{ $totalLabel ?? 'Total' }}</td>
              <td style="padding:12px 14px;font-size:15px;font-weight:800;text-align:right;background:#eef2ff;color:#3730a3;border-top:1px solid #e0e7ff">{{ $cur }} {{ $amount }}</td>
            </tr>
            @endif
          </table>
        </td></tr>
        <tr><td align="center" style="padding:18px 24px 8px">
          <a href="{{ $url }}" style="display:inline-block;background:#4f46e5;color:#ffffff;text-decoration:none;font-weight:700;font-size:14px;padding:11px 26px;border-radius:9px">View / print</a>
          <div style="font-size:11px;color:#9ca3af;margin-top:8px">The link works for 30 days. Use the PDF button to keep a copy.</div>
        </td></tr>
        <tr><td style="padding:16px 24px 20px;font-size:11px;color:#6b7280;border-top:1px solid #f1f2f6">
          <b style="color:#374151">{{ $company }}</b>@if($store->address)<br>{!! nl2br(e(trim($store->address))) !!}@endif
          @if($store->trn)<br>TRN: {{ $store->trn }}@endif
          @if($store->contact_number || $store->email)<br>{{ $store->contact_number }}@if($store->contact_number && $store->email) · @endif{{ $store->email }}@endif
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
