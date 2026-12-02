@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    table tbody tr td {
        padding: 2px 4px !important; /* Reduce padding and add !important to override */
        line-height: 1.5 !important;   /* Adjust line-height to reduce spacing */
    }

    table tbody tr {
        margin: 0 !important; /* Ensure no margin is applied */
    }
    /* Current shift bar */
    .shift-bar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;
                 background:#fafbfd; border:1px solid #eef0f4; border-radius:10px; padding:12px 16px; margin-bottom:14px; }
    .shift-bar .lbl { font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#6b7280; }
    .shift-bar .cur { font-size:18px; font-weight:700; color:#1f2937; }
    .shift-bar .cur .pill { display:inline-block; padding:2px 10px; border-radius:999px; background:#eeedfb; color:#4b49ac; font-size:13px; font-weight:600; margin-left:6px; }
    .shift-bar .nxt { font-size:12px; color:#6b7280; margin-top:2px; }
    .shift-bar .actions { display:flex; gap:8px; align-items:center; }
    .shift-bar .btn { height:34px; display:inline-flex; align-items:center; gap:6px; border-radius:7px; font-weight:600; }
    .skip-panel { border:1px solid #fde4b0; background:#fffaf0; border-radius:10px; padding:12px 16px; margin:-6px 0 14px; }
    .skip-panel .lbl { font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#92400e; }
    .skip-panel textarea { font-size:13px; resize:vertical; }
    .skip-panel .skip-actions { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-top:8px; flex-wrap:wrap; }
    .skip-panel .nxt { font-size:12px; color:#92400e; }
    .skip-panel .btn { height:32px; border-radius:7px; font-weight:600; }
    #value-table th.act, #value-table td.act { width:120px; text-align:center; }
    #value-table .start-btn { display:inline-flex; align-items:center; justify-content:center; gap:4px; min-width:84px; height:26px;
                              padding:0 12px; border-radius:999px; font-size:12px; font-weight:600; line-height:1; vertical-align:middle; }
    #value-table .start-btn i { font-size:15px; line-height:1; }
    #value-table tbody td { vertical-align:middle !important; }
    #value-table th.num, #value-table td.num { text-align:right; font-variant-numeric:tabular-nums; padding-right:14px !important; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Production Details</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                <hr>
                {{-- Current shift: date follows the shift sequence (no manual pick) --}}
                <div class="shift-bar">
                    <div>
                        <div class="lbl">Current shift</div>
                        <div class="cur">{{ sys_date($shiftDate) }} <span class="pill">{{ $shift->name }}</span></div>
                        <div class="nxt">Next: {{ sys_date($nextShiftDate) }} · {{ $nextShift->name ?? '' }}
                            @if($openInShift > 0) &nbsp;·&nbsp; {{ $openInShift }} open production(s) in this shift @endif
                        </div>
                    </div>
                    <div class="actions">
                        @if($openInShift > 0)
                            <a href="{{ url('shift-end/production') }}" class="btn btn-danger btn-sm"><i class="mdi mdi-clock-end"></i> End Shift</a>
                        @else
                            <button type="button" class="btn btn-warning btn-sm" id="skipShiftToggle"><i class="mdi mdi-skip-next"></i> Skip shift</button>
                        @endif
                    </div>
                </div>

                @if($openInShift === 0)
                    {{-- Skip panel: reason is required --}}
                    <form method="post" action="{{ route('production.shift.skip') }}" id="skipShiftForm" class="skip-panel" style="display:{{ $errors->has('reason') || old('reason') ? 'block' : 'none' }};">
                        @csrf
                        <div class="lbl" style="margin-bottom:6px;">Skip {{ sys_date($shiftDate) }} · {{ $shift->name }} — reason</div>
                        <textarea name="reason" class="form-control" rows="3" maxlength="240" required
                                  placeholder="e.g. Public holiday – no production planned">{{ old('reason') }}</textarea>
                        <div class="skip-actions">
                            <span class="nxt">Moves to {{ sys_date($nextShiftDate) }} · {{ $nextShift->name ?? '' }}. The skipped shift can't be used afterwards.</span>
                            <span>
                                <button type="button" class="btn btn-light btn-sm" id="skipShiftCancel">Cancel</button>
                                <button type="submit" class="btn btn-warning btn-sm"><i class="mdi mdi-skip-next"></i> Confirm skip</button>
                            </span>
                        </div>
                    </form>
                @endif

@if ($errors->any())
<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
@if($message = Session::get('success'))
<div class="alert alert-success">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                  <table class="table table-hover" id="value-table">
    <thead>
        <tr>
            <th>Date</th>
            <th>Order</th>
            <th>Product</th>
            <th>Unit</th>
            <th class="num">Qty</th>
            <th class="num">Produced Qty</th>
            <th class="act">Action</th>
        </tr>
    </thead>
    <tbody>
        @if(count($production))
            @foreach($production as $bm)
           @if( $bm['master']->quantity > $bm['master']->produced_qty)
            <tr class="main" style="color: blue;">
                    <td class="name">{{ $bm['master']->in_date ? sys_date($bm['master']->in_date) : '' }}</td>
                    <td class="name">{{ $bm['master']->invoice_no }}</td>
                    <td>
                        @foreach($bm['master']->products as $product)
                            {{ $product->name }}
                        @endforeach
                    </td>
                    <td>
                        @foreach($bm['master']->units as $unit)
                            {{ $unit->name }}
                        @endforeach
                    </td>
                    <td class="num">{{ number_format((float) $bm['master']->quantity, 3) }}</td>
                    <td class="num">{{ number_format((float) $bm['master']->produced_qty, 3) }}</td>
                    <td class="act"></td>
                </tr>
                @if(!empty($bm['details']))
                    @foreach($bm['details'] as $detail)
                        <tr class="sub">
                            <td colspan="2">-</td>
                            <td>{{ $detail['product_name'] }}</td>
                            <td>{{ $detail['bom_no'] }}  ({{ $detail['workcenter'] }})</td>
                            <td class="num">-</td>
                            <td class="num">{{ number_format((float) $detail['producedQty'], 3) }}</td>
                            <td class="act">
                                <a class="btn btn-primary btn-sm start-btn" href="{{ url('production-create/' . $detail['product_id'] . '/' . $bm['master']->id . '/' . $detail['bom_id']) }}"
                                   title="Start production of {{ $detail['product_name'] }}"><i class="mdi mdi-play-circle-outline"></i> Start</a>
                            </td>
                        </tr>
                    @endforeach
                @endif
                @endif
            @endforeach
        @else
            <tr>
                <td colspan="7">Sorry, no records found!</td>
            </tr>
        @endif
    </tbody>
</table>

                  </div>
                </div>
              </div>
            </div>
            </div>
            </div>
            
@endsection
@section('script')
<!-- <script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script> -->
<!-- <script>
    $(document).ready(function () {
        var t = $('#value-table').DataTable({
            "columnDefs": [{
                "searchable": false,
                "orderable": false,
                "targets": 0 // target the first column for serial numbers
            }],
            "order": [[1, 'asc']], // order by the second column (Code)
        });

        // Add serial number index in the first column
        t.on('order.dt search.dt', function () {
            t.column(0, { search: 'applied', order: 'applied' }).nodes().each(function (cell, i) {
                cell.innerHTML = i + 1;
            });
        }).draw();
    });
</script> -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

@if(session('invoice_no'))
<script>
    Swal.fire({
        title: 'Production Saved!',
        text: 'Invoice No: {{ session('invoice_no') }}',
        icon: 'success'
    });
</script>
@endif
<script>
// Skip: the shift date follows the sequence, so a skipped shift can't be used again.
document.addEventListener('DOMContentLoaded', function () {
    var f = document.getElementById('skipShiftForm');
    if (!f) return;
    var t = document.getElementById('skipShiftToggle');
    var c = document.getElementById('skipShiftCancel');
    if (t) t.addEventListener('click', function () { f.style.display = 'block'; f.querySelector('textarea').focus(); });
    if (c) c.addEventListener('click', function () { f.style.display = 'none'; });
    f.addEventListener('submit', function (e) {
        if (!f.querySelector('textarea').value.trim()) { e.preventDefault(); alert('Please enter the reason for skipping.'); return; }
        var msg = {!! json_encode('Skip ' . sys_date($shiftDate) . ' · ' . $shift->name . '?' . "\n\n"
            . 'This moves to the next shift: ' . sys_date($nextShiftDate) . ' · ' . ($nextShift->name ?? '') . '. '
            . 'The skipped shift (' . sys_date($shiftDate) . ' · ' . $shift->name . ') cannot be used for productions afterwards.') !!};
        if (!confirm(msg)) e.preventDefault();
    });
});
</script>

@endsection
