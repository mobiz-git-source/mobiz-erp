<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: Arial, sans-serif; font-size: 13px; color: #333; }
    h2 { color: #cc0000; margin-bottom: 4px; }
    h3 { background: #2D4099; color: #fff; padding: 6px 10px; margin: 20px 0 0; font-size: 14px; }
    table { border-collapse: collapse; width: 100%; margin-bottom: 10px; }
    th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; font-size: 12px; }
    th { background: #e8ebf7; }
    .store-heading { background: #333; color: #fff; padding: 8px 10px; margin-top: 25px; font-size: 15px; }
    .diff-cell { color: #cc0000; font-weight: bold; }
</style>
</head>
<body>

<h2>{{ count($results) ? 'Reconciliation Mismatch Alert' : 'Reconciliation alert' }}</h2>
@if(!empty($note))<p><b>{{ $note }}</b></p>@endif
@if(count($results))<p>The following discrepancies were detected during the hourly reconciliation check.</p>@endif

@foreach($results as $storeId => $checks)
    <div class="store-heading">Store ID: {{ $storeId }}{{ ($n = \Illuminate\Support\Facades\DB::table('store')->where('id', $storeId)->value('name')) ? ' — ' . $n : '' }}</div>

    @foreach($checks as $checkName => $data)
        <h3>{{ $checkName }}</h3>
        <table>
            <thead>
                <tr>
                    @php $hasSince = isset($data['rows'][0]['_since']); @endphp
                    @if($hasSince)<th>Status</th>@endif
                    @foreach($data['headers'] as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($data['rows'] as $row)
                    <tr style="{{ !empty($row['_new']) ? 'background:#fff4f4' : '' }}">
                        @if(isset($row['_since']))
                            <td style="white-space:nowrap">@if(!empty($row['_new']))<b style="color:#cc0000">NEW</b>@else open since {{ \Carbon\Carbon::parse($row['_since'])->format('d-M H:i') }}@endif</td>
                        @endif
                        @foreach($data['headers'] as $header)
                            <td class="{{ $header === 'Difference' ? 'diff-cell' : '' }}">
                                {{ $row[$header] ?? '' }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
@endforeach

@if(!empty($slow))
    {{-- (2026-11-20) pages slower than SLOW_REQUEST_SECONDS since the last check (laravel.log "REQUEST SLOW") --}}
    <div class="store-heading" style="background:#a86b0f">Slow pages since the last check</div>
    <p style="margin:6px 0">Most time lost first. "In database": share of the time spent in queries (high = a query or index to fix;
       low = the PHP code or the server). Company "—" = not signed in.</p>
    <table>
        <thead><tr>@foreach(array_keys($slow[0]) as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach($slow as $r)
            <tr>@foreach($r as $h => $v)<td style="{{ $h === 'Slowest query' ? 'font-family:monospace;font-size:11px;color:#555' : 'white-space:nowrap' }}">{{ $v }}</td>@endforeach</tr>
        @endforeach
        </tbody>
    </table>
    @if(($slowMore ?? 0) > 0)<p style="color:#888">…and {{ $slowMore }} more page(s).</p>@endif
@endif

<p style="color:#888; font-size:11px; margin-top:30px;">
    This is an automated alert generated hourly. To add or remove recipients, update the
    <code>reconciliation_alert_recipients</code> table.
</p>

</body>
</html>
