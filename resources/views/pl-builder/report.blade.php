@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    .pl-amount {
        text-align: right !important;
    }
    .bg-light-subtle {
        background-color: #f8f9fa !important;
    }
    .pl-clickable {
        cursor: pointer;
    }
    .pl-clickable:hover {
        background-color: #eef4ff;
    }
    .monthly-table th,
    .monthly-table td {
        white-space: nowrap;
        font-size: 0.875rem;
    }
    .monthly-table thead th {
        position: sticky;
        top: 0;
        background: #f1f3f5;
        z-index: 1;
    }
   
    /* Make date inputs and select look identical */
    #plForm .form-control,
    #plForm .form-select {
        height: 38px;
        padding: 0.375rem 0.75rem;
        font-size: 1rem;
        line-height: 1.5;
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
        background-color: #fff;
    }

    /* Align label height so all three columns line up */
    #plForm .form-label {
        margin-bottom: 0.5rem;
        font-weight: 500;
    }
    /* Monthly split: fixed-width Section column with ellipsis + hover tooltip */
    .monthly-table .pl-section-col {
        width: 260px;
        min-width: 260px;
        max-width: 260px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Profit & Loss Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
        <div class="card-header">
            <h3 class="mb-0">Profit &amp; Loss Report</h3>
        </div>

        <div class="card-body">
           <form id="plForm" class="row g-3">
    @csrf
    <div class="col-md-2">
        <label class="form-label">From Date</label>
        <input type="date" name="from" class="form-control" required
               value="{{ date('Y-m-01') }}">
    </div>

    <div class="col-md-2">
        <label class="form-label">To Date</label>
        <input type="date" name="to" class="form-control" required
               value="{{ date('Y-m-t') }}">
    </div>

    <div class="col-md-2">
        <label class="form-label">Report Type</label>
        <select name="report_type" id="reportType" class="form-select">
            <option value="report" selected>Report</option>
            <option value="monthly">Monthly Split</option>
        </select>
    </div>

    <div class="col-md-2 d-flex align-items-end">
        <button type="button" id="btnGenerate" class="btn btn-primary w-100">
            <i class="fas fa-calculator"></i> Generate
        </button>
    </div>

    <div class="col-md-2 d-flex align-items-end">
        <a id="btnPdf" class="btn btn-danger w-100" target="_blank" href="#">
            <i class="fas fa-file-pdf"></i> PDF
        </a>
    </div>

    <div class="col-md-2 d-flex align-items-end">
        <a id="btnExcel" class="btn btn-success w-100" href="#">
            <i class="fas fa-file-excel"></i> Excel
        </a>
    </div>
</form>

            <hr>

            <div id="loading" class="text-center d-none">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p>Generating report...</p>
            </div>

            <div id="plResult" class="mt-4"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Function to get CSRF token safely
function getCsrfToken() {
    const metaTag = document.querySelector('meta[name="csrf-token"]');
    if (metaTag) {
        return metaTag.getAttribute('content');
    }

    const tokenInput = document.querySelector('input[name="_token"]');
    if (tokenInput) {
        return tokenInput.value;
    }

    console.warn('CSRF token not found');
    return '';
}

// ---------- Currency Formatting ----------
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.00';

    const decimals = {{ $currencyDecimals ?? 2 }};

    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    }).format(value);
}

// ---------- Standard Report Renderer (unchanged) ----------
function renderSection(section, level = 0) {
    const indent = level * 25;
    let html = '';

    let bgClass = '';
    let textClass = 'fw-bold';

    if (level === 0) {
        bgClass = 'bg-light';
    } else if (level === 1) {
        bgClass = 'bg-light-subtle';
        textClass = 'fw-semibold';
    }

    let sectionClass = '';
    if (section.type === 'formula') {
        sectionClass = 'border border-dark';
        textClass += ' text-primary';
    }

    const clickable = section.type === 'gl_group' ? 'pl-clickable' : '';

    html += `
        <div class="row ${bgClass} ${sectionClass} py-2 border-top ${clickable}"
             data-section-id="${section.id}">
            <div class="col-8" style="padding-left: ${indent}px;">
                <span class="${textClass}">${section.title}</span>
                ${
                    section.type === 'formula' && section.formula
                        ? `<small class="text-muted ms-2">(${section.formula})</small>`
                        : ''
                }
            </div>
            <div class="col-4 text-right">
                ${
                    section.type === 'header'
                        ? ''
                        : `<span class="${textClass} d-block pl-amount">${formatCurrency(section.value)}</span>`
                }
            </div>
        </div>
    `;

    if (section.type === 'gl_group') {
        html += `
            <div class="row d-none" id="drilldown-${section.id}">
                <div class="col-12 ps-5">
                    <div class="spinner-border spinner-border-sm"></div> Loading...
                </div>
            </div>
        `;
    }

    if (section.children && section.children.length > 0) {
        section.children.forEach(child => {
            html += renderSection(child, level + 1);
        });
    }

    return html;
}

// ---------- Monthly Split Renderer (NEW) ----------
function formatMonthLabel(ym) {
    const [y, m] = ym.split('-');
    const d = new Date(parseInt(y), parseInt(m) - 1, 1);
    return d.toLocaleString('en-US', { month: 'short', year: 'numeric' });
}

function renderMonthlyReport(data, from, to) {
    const months = data.months;
    const report = data.report;

    let html = `
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    Profit &amp; Loss Statement — Monthly Split
                    <small class="float-end">${from} to ${to}</small>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0 monthly-table">
                        <thead class="table-light">
                            <tr>
                               <th class="pl-section-col">Section</th>
                                ${months.map(m =>
                                    `<th class="text-right">${formatMonthLabel(m)}</th>`
                                ).join('')}
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    function renderRow(section, level = 0) {
        const indent    = level * 20;
        const isHeader  = section.type === 'header';
        const isFormula = section.type === 'formula';

        let rowClass = '';
        if (isHeader)  rowClass = 'fw-bold bg-light';
        if (isFormula) rowClass = 'fw-semibold text-primary';

                let row = `<tr class="${rowClass}">`;

        // Build the full tooltip text (title + formula, if any)
        const tooltipText = isFormula && section.formula
            ? `${section.title} (${section.formula})`
            : section.title;

        row += `<td class="pl-section-col" style="padding-left:${indent + 8}px;" title="${tooltipText}">${section.title}`;
        if (isFormula && section.formula) {
            row += ` <small class="text-muted">(${section.formula})</small>`;
        }
        row += `</td>`;

        months.forEach(m => {
            const val = section.monthly_values ? (section.monthly_values[m] ?? 0) : 0;
            row += `<td class="text-right">${isHeader ? '' : formatCurrency(val)}</td>`;
        });

        row += `<td class="text-right">${isHeader ? '' : formatCurrency(section.value)}</td>`;
        row += `</tr>`;

        if (section.children && section.children.length) {
            section.children.forEach(c => row += renderRow(c, level + 1));
        }

        return row;
    }

    report.forEach(section => {
        html += renderRow(section);
    });

    html += `</tbody></table></div></div></div>`;
    document.getElementById('plResult').innerHTML = html;
}

// ---------- Generate Button ----------
document.getElementById('btnGenerate').addEventListener('click', function() {
    const fromInput = document.querySelector("[name='from']");
    const toInput   = document.querySelector("[name='to']");

    if (!fromInput.value || !toInput.value) {
        alert('Please select both dates');
        return;
    }

    const form        = new FormData(document.getElementById('plForm'));
    const loadingEl   = document.getElementById('loading');
    const resultEl    = document.getElementById('plResult');
    const btnGenerate = this;

    btnGenerate.disabled = true;
    btnGenerate.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';

    loadingEl.classList.remove('d-none');
    resultEl.innerHTML = '';

    const csrfToken = getCsrfToken();

    const headers = {
        "X-Requested-With": "XMLHttpRequest",
        "Accept": "application/json"
    };

    if (csrfToken) {
        headers["X-CSRF-TOKEN"] = csrfToken;
    }

    fetch("{{ route('pl.report.generate') }}", {
        method: "POST",
        headers: headers,
        body: form
    })
    .then(async response => {
        console.log('Response status:', response.status, response.statusText);

        const responseText = await response.text();
        console.log('Raw response (first 500 chars):', responseText.substring(0, 500));

        let data;

        try {
            data = JSON.parse(responseText);
            console.log('Parsed JSON data:', data);
        } catch (e) {
            console.error('JSON Parse Error:', e.message);
            console.error('Response that failed to parse:', responseText);

            if (responseText.includes('<!DOCTYPE') || responseText.includes('<html')) {
                throw new Error('Server returned HTML error page. Check Laravel logs.');
            }

            throw new Error(`JSON Parse Error: ${e.message}\nResponse: ${responseText.substring(0, 200)}`);
        }

        if (!response.ok) {
            console.error('Server returned error:', response.status);

            if (data.gl_list && Array.isArray(data.gl_list)) {
                throw new Error(
                    data.message + ":\n\n" + data.gl_list.join(", ")
                );
            }

            if (response.status === 422 && data.errors) {
                const errors = Object.values(data.errors).flat().join(', ');
                throw new Error(`Validation Error: ${errors}`);
            }

            if (data.error) {
                let errorMsg = data.message || 'Server error';

                if (data.file || data.line) {
                    errorMsg += `\nFile: ${data.file || 'N/A'} Line: ${data.line || 'N/A'}`;
                }

                if (data.trace && window.location.hostname === 'localhost') {
                    console.error('Server Trace:', data.trace);
                }

                throw new Error(errorMsg);
            }

            throw new Error(`HTTP ${response.status}: ${data.message || response.statusText}`);
        }

        return data;
    })
    .then(data => {
        console.log('Processing successful data:', data);

        loadingEl.classList.add('d-none');
        btnGenerate.disabled = false;
        btnGenerate.innerHTML = '<i class="fas fa-calculator"></i> Generate Report';

        // ---- NEW: Handle monthly split response ----
        if (data && !Array.isArray(data) && data.report_type === 'monthly') {
            if (!data.report || data.report.length === 0) {
                resultEl.innerHTML = `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No P&L sections found. Please configure your P&L structure first.
                    </div>`;
                return;
            }

            renderMonthlyReport(data, fromInput.value, toInput.value);
            return;
        }
        // ---- END NEW ----

        // Standard Report mode below (unchanged)
        if (!data || (Array.isArray(data) && data.length === 0)) {
            resultEl.innerHTML = `
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No P&L sections found. Please configure your P&L structure first.
                </div>
            `;
            return;
        }

        if (data.error) {
            throw new Error(data.message || 'Unknown error in response');
        }

        if (!Array.isArray(data)) {
            console.warn('Data is not an array:', data);
            throw new Error('Invalid data format received from server');
        }

        let html = `
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        Profit &amp; Loss Statement
                        <small class="float-end">${fromInput.value} to ${toInput.value}</small>
                    </h5>
                </div>
                <div class="card-body p-0">
        `;

        data.forEach(section => {
            html += renderSection(section);
        });

        html += `
        `;

        resultEl.innerHTML = html;
    })
    .catch(error => {
        console.error('Fetch Error Details:');
        console.error('Name:', error.name);
        console.error('Message:', error.message);
        console.error('Stack:', error.stack);

        loadingEl.classList.add('d-none');
        btnGenerate.disabled = false;
        btnGenerate.innerHTML = '<i class="fas fa-calculator"></i> Generate Report';

        let lineInfo = '';
        const lineMatch = error.message.match(/line[:\s]*(\d+)/i);
        if (lineMatch) {
            lineInfo = `Error occurred at line: ${lineMatch[1]}`;
        }

        resultEl.innerHTML = `
            <div class="alert alert-danger">
                <h5 class="alert-heading">
                    <i class="fas fa-exclamation-triangle"></i> Failed to Generate Report
                </h5>
                <div class="error-details">
                    <p><strong>Error:</strong> ${error.message}</p>
                    ${lineInfo ? `<p><strong>Location:</strong> ${lineInfo}</p>` : ''}
                </div>
                <hr>
                <div class="debug-actions mt-2">
                    <button class="btn btn-sm btn-outline-primary" onclick="location.reload()">
                        <i class="fas fa-sync-alt"></i> Reload Page
                    </button>
                </div>
            </div>
        `;
    });
});

// Auto-generate on page load
document.addEventListener('DOMContentLoaded', function() {
    // if (fromInput && toInput && fromInput.value && toInput.value) {
    //     setTimeout(() => {
    //         document.getElementById('btnGenerate').click();
    //     }, 500);
    // }
});

// ---------- PDF Export ----------
document.getElementById('btnPdf').addEventListener('click', function () {
    const from = document.querySelector('[name=from]').value;
    const to   = document.querySelector('[name=to]').value;

    this.href = `{{ route('pl.report.export.pdf') }}?from=${from}&to=${to}`;
});

// ---------- Excel Export ----------
document.getElementById('btnExcel').addEventListener('click', function (e) {
    e.preventDefault();

    const from       = document.querySelector('[name=from]').value;
    const to         = document.querySelector('[name=to]').value;
    const reportType = document.getElementById('reportType').value;

    if (!from || !to) {
        alert('Please select both dates');
        return;
    }

    // Direct navigation triggers file download
    window.location.href = `{{ route('pl.report.export.excel') }}?from=${from}&to=${to}&report_type=${reportType}`;
});

// ---------- Drilldown on GL group click (Report mode only) ----------
document.addEventListener('click', function (e) {
    const row = e.target.closest('.pl-clickable');
    if (!row) return;

    const sectionId = row.dataset.sectionId;
    const container = document.getElementById(`drilldown-${sectionId}`);

    if (!container) return;

    if (!container.classList.contains('d-none')) {
        container.classList.add('d-none');
        return;
    }

    container.classList.remove('d-none');

    fetch(`{{ route('pl.report.drilldown') }}?section_id=${sectionId}&from=${document.querySelector('[name=from]').value}&to=${document.querySelector('[name=to]').value}`)
        .then(res => res.json())
        .then(data => {
            let html = `<table class="table table-sm table-bordered mt-2">
                <thead>
                    <tr>
                        <th>GL Account</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end">Credit</th>
                    </tr>
                </thead><tbody>`;

            data.forEach(gl => {
                html += `
                    <tr>
                        <td>${gl.account}</td>
                        <td class="pl-amount">${formatCurrency(gl.dr)}</td>
                        <td class="pl-amount">${formatCurrency(gl.cr)}</td>
                    </tr>
                `;
            });

            html += '</tbody></table>';
            container.innerHTML = html;
        });
});
</script>
@endsection