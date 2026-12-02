@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    table tbody tr td {
        padding: 2px 4px !important;
        line-height: 1.5 !important;
    }
    table tbody tr { margin: 0 !important; }

    #loadingOverlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(255,255,255,0.75);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 12px;
    }
    #loadingOverlay.active { display: flex; }
    .spinner-ring {
        width: 48px; height: 48px;
        border: 5px solid #dee2e6;
        border-top-color: #0d6efd;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    #statsBar { font-size: 13px; }
    #statsBar .stat-pill {
        display: inline-block;
        padding: 2px 10px;
        border-radius: 999px;
        font-weight: 600;
        margin-right: 6px;
    }
    tr.holiday-row { background-color: #f8d7da !important; }
    tr.absent-row  { background-color: #fff3cd !important; }

    /* ── Frozen header ── */
    .table-responsive { overflow: auto; max-height: 72vh; }
    #value-table thead tr th {
        position: sticky;
        top: 0;
        z-index: 2;
        background-color: rgb(75, 73, 172) !important;
        color: #fff !important;
    }

    /* ── DataTables: length + search on same row ── */
    div.dataTables_wrapper div.dataTables_length { float: left; }
    div.dataTables_wrapper div.dataTables_filter { float: right; text-align: right; }
    div.dataTables_wrapper div.dataTables_length select { width: auto; display: inline; }
    div.dataTables_wrapper div.dataTables_filter input  { width: 180px; display: inline; margin-left: 4px; }
    /* clear the float after both controls */
    div.dataTables_wrapper div.dataTables_info,
    div.dataTables_wrapper div.dataTables_paginate { clear: both; }
</style>

{{-- Loading overlay --}}
<div id="loadingOverlay">
    <div class="spinner-ring"></div>
    <div class="text-muted fw-semibold" id="loadingText">Loading attendance data…</div>
</div>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Attendance Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    {{-- Filter Form --}}
                    <form method="GET" action="{{ url('attendance/report') }}" id="reportForm">
                        @php $defaultDate = \Carbon\Carbon::now()->format('Y-m-d'); @endphp
                        <div class="row mb-3 mz-filters">
                            <div class="col-md-3">
                                <label>From Date</label>
                                <input type="date" name="from_date" id="fromDate" class="form-control"
                                       value="{{ request('from_date', $defaultDate) }}">
                            </div>
                            <div class="col-md-3">
                                <label>To Date</label>
                                <input type="date" name="to_date" id="toDate" class="form-control"
                                       value="{{ request('to_date', $defaultDate) }}">
                            </div>
                            <div class="col-md-3">
                                <label>Employee <span class="text-muted" style="font-size:11px">(optional)</span></label>
                                <select name="employee_id" id="employeeSelect" class="form-control">
                                    <option value="">— All Employees —</option>
                                </select>
                            </div>
                            <div class="col-md-3 mt-4 d-flex gap-2 align-items-end">
                                <button type="submit" class="btn btn-primary mt-2">Search</button>
                                <button type="button" class="btn btn-success mt-2" id="exportBtn">
                                    <i class="fa fa-file-excel-o"></i> Export to Excel
                                </button>
                            </div>
                        </div>
                    </form>

                    {{-- Stats bar --}}
                    <div id="statsBar" class="mb-2"></div>

                    {{-- Table --}}
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-sm"
                               style="font-size: 12px;" id="value-table">
                            <thead>
                                <tr>
                                    <th>S.No.</th>
                                    <th>Name</th>
                                    <th>Date</th>
                                    <th>Shift</th>
                                    <th>In Time</th>
                                    <th>Out Time</th>
                                    <th style="text-align:right">Total Hours</th>
                                    <th style="text-align:right">Rounded Hours</th>
                                    <th style="text-align:right">Hours Per Day</th>
                                    <th style="text-align:right">OT Hours</th>
                                    <th>Exception</th>
                                    <th>Meal Break Out</th>
                                    <th>Meal Break In</th>
                                    <th style="text-align:right">Meal Excess</th>
                                    <th>Machine In</th>
                                    <th>Machine Meal Out</th>
                                    <th>Machine Meal In</th>
                                    <th>Machine Out</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="tableBody">
                                {{-- Filled by JS --}}
                            </tbody>
                            <tfoot>
                                <tr style="font-weight:bold; background-color:#f0f0f0;">
                                    <td colspan="7">Total</td>
                                    <td style="text-align:right" id="footRounded"></td>
                                    <td></td>
                                    <td style="text-align:right" id="footOT"></td>
                                    <td colspan="9"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection
@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
(function () {
    // ── helpers ────────────────────────────────────────────────────────────
    const dash = v => (v == null || v === '' || v === '00:00:00') ? '—' : v;
    const fmt2  = v => (v == null) ? '—' : parseFloat(v).toFixed(2);
    const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    const fmtDate = v => {
        if (!v) return '—';
        const [y, m, d] = v.split('-');
        return `${d}-${months[+m - 1]}-${y}`;
    };

    function calcOut(date, inT, outT) {
        // mirrors the blade logic: if out < in, add a day
        if (!outT || outT === '00:00:00') return '—';
        // simple string compare works for HH:mm:ss on same date
        return outT < inT ? outT + ' (+1)' : outT;
    }

    // ── build all <tr> as one HTML string (fastest DOM approach) ───────────
    function buildRows(data) {
        let html = '';
        let totalRounded = 0, totalOT = 0;

        data.forEach(r => {
            totalRounded += parseFloat(r.rounded_hours) || 0;
            totalOT      += parseFloat(r.ot_hours)      || 0;

            const inT  = r.in_time  || '00:00:00';
            const outT = r.out_time || '00:00:00';

            // row class
            let cls = '';
            if (r.is_holiday == 1)                        cls = 'holiday-row';
            else if (r.exception === 'Absent')            cls = 'absent-row';

            const excStyle = r.exception ? ' style="color:red"' : '';
            const mealExStyle = r.meal_break_excess ? ' style="text-align:right;color:red"' : ' style="text-align:right"';

            html += `<tr class="${cls}">
                <td>${r.serial_no ?? ''}</td>
                <td>${r.name ?? ''}</td>
                <td>${fmtDate(r.date)}</td>
                <td>${dash(r.shift)}</td>
                <td>${dash(inT)}</td>
                <td>${outT === '00:00:00' ? '—' : outT}</td>
                <td style="text-align:right">${dash(r.total_hours)}</td>
                <td style="text-align:right">${fmt2(r.rounded_hours)}</td>
                <td style="text-align:right">${fmt2(r.normal_hours)}</td>
                <td style="text-align:right">${fmt2(r.ot_hours)}</td>
                <td${excStyle}>${r.exception ?? ''}</td>
                <td>${dash(r.meal_break_out)}</td>
                <td>${dash(r.meal_break_in)}</td>
                <td${mealExStyle}>${r.meal_break_excess ?? ''}</td>
                <td>${dash(r.machine_in)}</td>
                <td>${dash(r.machine_meal_break_out)}</td>
                <td>${dash(r.machine_meal_break_in)}</td>
                <td>${dash(r.machine_out)}</td>
                <td><a class="btn btn-warning btn-sm" href="/attlog/report/employee/${encodeURIComponent(r.employeeID ?? '')}">Log</a></td>
            </tr>`;
        });

        document.getElementById('footRounded').textContent = totalRounded.toFixed(2);
        document.getElementById('footOT').textContent      = totalOT.toFixed(2);

        return html;
    }

    // ── stats bar ──────────────────────────────────────────────────────────
    function renderStats(data) {
        const total   = data.length;
        const present = data.filter(r => r.in_time && r.in_time !== '00:00' && r.exception !== 'Absent').length;
        const absent  = data.filter(r => r.exception === 'Absent').length;
        const late    = data.filter(r => r.exception && r.exception.includes('Late Entry')).length;
        const holiday = data.filter(r => r.is_holiday == 1).length;
        const ot      = data.filter(r => parseFloat(r.ot_hours) > 0).length;

        document.getElementById('statsBar').innerHTML = `
            <span class="stat-pill" style="background:#e8f4fd;color:#0d6efd">Total: ${total}</span>
            <span class="stat-pill" style="background:#d1e7dd;color:#0a3622">Present: ${present}</span>
            <span class="stat-pill" style="background:#f8d7da;color:#842029">Absent: ${absent}</span>
            <span class="stat-pill" style="background:#fff3cd;color:#664d03">Late: ${late}</span>
            <span class="stat-pill" style="background:#cfe2ff;color:#084298">Holiday: ${holiday}</span>
            <span class="stat-pill" style="background:#d1f2eb;color:#0b5345">OT: ${ot}</span>`;
    }

    // ── DataTable instance ─────────────────────────────────────────────────
    let dt = null;

    function initDataTable() {
        if (dt) { dt.destroy(); dt = null; }
        dt = $('#value-table').DataTable({
            ordering:    false,
            pageLength:  2500,
            lengthMenu:  [100, 500, 1000, 2500, 5000],
            responsive:  true,
            searching:   true,
            dom:         'lfrtip',   // l=length  f=filter  r=processing  t=table  i=info  p=pagination
        });
    }

    // ── fetch + render ─────────────────────────────────────────────────────
    function loadReport(from, to, employeeId = '') {
        const overlay = document.getElementById('loadingOverlay');
        overlay.classList.add('active');

        if (dt) { dt.destroy(); dt = null; }

        const empParam = employeeId ? `&employee_id=${employeeId}` : '';
        fetch(`/attendance/report?from_date=${from}&to_date=${to}${empParam}&json=1`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => {
            // (2026-11-19) show the server's own message, not only the status
            if (!r.ok) return r.json().catch(function () { return {}; }).then(function (j) { throw new Error((j && j.message) ? j.message : 'Server error ' + r.status); });
            return r.json();
        })
        .then(res => {
            overlay.classList.remove('active');

            if (!res.status || !res.data || !res.data.length) {
                document.getElementById('tableBody').innerHTML =
                    '<tr><td colspan="19" class="text-center text-muted py-3">No records found.</td></tr>';
                document.getElementById('statsBar').innerHTML = '';
                return;
            }

            document.getElementById('tableBody').innerHTML = buildRows(res.data);
            renderStats(res.data);
            initDataTable();
        })
        .catch(err => {
            overlay.classList.remove('active');
            alert('Failed to load report: ' + err.message);
        });
    }

    // ── load employee dropdown ─────────────────────────────────────────────
    fetch('/attendance/employees', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(res => {
            if (!res.status) return;
            const sel = document.getElementById('employeeSelect');
            const savedId = new URLSearchParams(window.location.search).get('employee_id') ?? '';
            res.data.forEach(emp => {
                const opt = document.createElement('option');
                opt.value = emp.id;
                opt.textContent = emp.name;
                if (String(emp.id) === savedId) opt.selected = true;
                sel.appendChild(opt);
            });
        });


    document.getElementById('reportForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const from       = document.getElementById('fromDate').value;
        const to         = document.getElementById('toDate').value;
        const employeeId = document.getElementById('employeeSelect').value;
        if (!from || !to) return alert('Please select both dates.');

        const url = new URL(window.location);
        url.searchParams.set('from_date', from);
        url.searchParams.set('to_date', to);
        employeeId ? url.searchParams.set('employee_id', employeeId)
                   : url.searchParams.delete('employee_id');
        window.history.pushState({}, '', url);

        loadReport(from, to, employeeId);
    });

    // ── export ─────────────────────────────────────────────────────────────
    document.getElementById('exportBtn').addEventListener('click', function () {
        const table = document.getElementById('value-table');
        const wb    = XLSX.utils.table_to_book(table, { sheet: 'Sheet1' });
        const from  = document.getElementById('fromDate').value;
        const to    = document.getElementById('toDate').value;
        XLSX.writeFile(wb, `Attendance_${from}_${to}.xlsx`);
    });

    // ── auto-load if dates already in URL (page refresh / direct link) ─────
    const params = new URLSearchParams(window.location.search);
    const fromP  = params.get('from_date');
    const toP    = params.get('to_date');
    const empP   = params.get('employee_id') ?? '';
    if (fromP && toP) {
        loadReport(fromP, toP, empP);
    }

})();
</script>
@endsection
