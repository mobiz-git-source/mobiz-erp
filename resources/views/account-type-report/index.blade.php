@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Account type report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
   

    <div class="card shadow-lg p-4 mt-3">
        @if(session('message'))
            <div class="alert alert-info">{{ session('message') }}</div>
        @endif

        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="from_date" class="form-label">From Date</label>
                <input type="date" id="from_date" name="from_date" value="{{ request('from_date', date('Y-m-d')) }}" class="form-control equal-input">
            </div> 
            
            <div class="col-md-4">
                <label for="to_date" class="form-label">To Date</label>
                <input type="date" id="to_date" name="to_date" value="{{ request('to_date', date('Y-m-d')) }}" class="form-control equal-input">
            </div>
            
            <div class="col-md-4">
                <label for="account" class="form-label">Account Type</label>
                <select name="account" class="form-select equal-input select2" >
                    <option value="">Select Account Type</option>
                    <option value="Asset" {{ request('account') == 'Asset' ? 'selected' : '' }}>Asset</option>
                    <option value="Liability" {{ request('account') == 'Liability' ? 'selected' : '' }}>Liability</option>
                    <option value="Revenue" {{ request('account') == 'Revenue' ? 'selected' : '' }}>Revenue</option>
                    <option value="Expense" {{ request('account') == 'Expense' ? 'selected' : '' }}>Expense</option>
                    <option value="Equity" {{ request('account') == 'Equity' ? 'selected' : '' }}>Equity</option>
                </select>
            </div>
            
            <div class="col-md-12">
                <div class="d-flex justify-content-center mt-3">
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="fa fa-refresh"></i> Generate Report
                    </button>
                </div>
            </div>
        </form>
    </div>

    @if(request()->has('account'))
        <div class="d-flex justify-content-between align-items-center mt-4">
            <h4 class="text-secondary">
                Account Type: <span class="text-primary">{{ $account_type }}</span> | 
                Period: {{ request('from_date', date('Y-m-d')) }} to {{ request('to_date', date('Y-m-d')) }}
            </h4>
            <button type="button" class="btn btn-success btn-sm" id="exportExcel">
                <i class="fa fa-file-excel-o"></i> Export to Excel
            </button>
        </div>

        <!-- Hierarchical View -->
        <div class="table-responsive mt-4">
            <table id="hierarchical-table" class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th width="40%">Account Name</th>
                        <th width="15%" class="text-right">Debit (Dr)</th>
                        <th width="15%" class="text-right">Credit (Cr)</th>
                        <th width="15%" class="text-right">Balance</th>
                        <th width="15%" class="text-right">Type</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Opening Balance Row -->
                    
                    <tr class="table-info">
                        <td class="text-right fw-bold" colspan="2">Opening Balance:</td>
                        <td class="text-right fw-bold">{{ $opening_balance > 0 ? number_format($opening_balance,$currencyDecimals ?? 2) . ' Dr' : '' }}</td>
                        <td class="text-right fw-bold">{{ $opening_balance < 0 ? number_format(abs($opening_balance),$currencyDecimals ?? 2) . ' Cr' : '' }}</td>
                        <td></td>
                    </tr>
                    
                    <!-- Top Level Groups (Always Visible) -->
                    @foreach($tree as $account)
                        @if($account->classification == 'Group')
                            @include('account-type-report.partials.hierarchical-row', [
                                'account' => $account, 
                                'level' => 0,
                                'showChildren' => false
                            ])
                        @endif
                    @endforeach
                    
                    <!-- Top Level Normal Accounts without parent (Always Visible) -->
                    @foreach($tree as $account)
                        @if($account->classification == 'Normal' && empty($account->parent_id))
                            @include('account-type-report.partials.hierarchical-row', [
                                'account' => $account, 
                                'level' => 0,
                                'showChildren' => true
                            ])
                        @endif
                    @endforeach
                    
                 
                    <tr class="table-success">
                        <td class="text-right fw-bold" colspan="2">Total Debit/Credit:</td>
                        <td class="text-right fw-bold ">{{ number_format($total_dr,$currencyDecimals ?? 2) }}</td>
                        <td class="text-right fw-bold">{{ number_format($total_cr, $currencyDecimals ??2) }}</td>
                        <td></td>
                    </tr>
                    <tr class="table-warning">
                        <td class="text-right fw-bold" colspan="2">Closing Balance:</td>
                        <td class="text-erightnd fw-bold">{{ $closing_balance > 0 ? number_format($closing_balance, $currencyDecimals ??2) . ' Dr' : '' }}</td>
                        <td class="text-right fw-bold">{{ $closing_balance < 0 ? number_format(abs($closing_balance), $currencyDecimals ?? 2) . ' Cr' : '' }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @else
        <div class="alert alert-info mt-4 text-center">
            <i class="fa fa-info-circle"></i> Please select an Account Type and click "Generate Report" to view data.
        </div>
    @endif
</div>
 </div>
  </div>
   </div>
    </div>
@endsection
@section('script')
<script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {

    // ------- Select2 -------
    $('.select2').select2({
        placeholder: "Select Account Type",
        allowClear: true
    });

    // ------- Export to Excel -------
    const exportExcelBtn = document.getElementById('exportExcel');
    if (exportExcelBtn) {
        exportExcelBtn.addEventListener('click', function () {
            let table = document.querySelector("#hierarchical-table");
            if (!table) {
                alert('No table found to export!');
                return;
            }

            let wb = XLSX.utils.book_new();
            let ws = XLSX.utils.table_to_sheet(table);

            let title = "Account Type Report - {{ $account_type ?? 'All' }} | {{ request('from_date', date('Y-m-d')) }} to {{ request('to_date', date('Y-m-d')) }}";
            XLSX.utils.sheet_add_aoa(ws, [[title]], { origin: "A1" });

            if (ws['!ref']) {
                const range = XLSX.utils.decode_range(ws['!ref']);
                for (let C = range.s.c; C <= range.e.c; ++C) {
                    ws['!cols'] = ws['!cols'] || [];
                    ws['!cols'][C] = { wch: 20 };
                }
            }

            XLSX.utils.book_append_sheet(wb, ws, "Account Type Report");

            const filename = "Account_Type_Report_{{ $account_type ?? 'All' }}_{{ date('Y-m-d') }}.xlsx";
            XLSX.writeFile(wb, filename);
        });
    }

    // ------- Hierarchical toggle: delegated, no duplicate listeners -------

    // 1. Hide every non-root row up-front (rows whose data-parent is not empty)
    document.querySelectorAll('tr[data-parent]').forEach(function (row) {
        if (row.dataset.parent !== '') {
            row.style.display = 'none';
        }
    });

    // 2. ONE delegated click handler for the whole document.
    //    Works for the toggle button AND for clicking anywhere on the row.
    document.addEventListener('click', function (e) {
        const row = e.target.closest('tr.hierarchical-row');
        if (!row) return;

        const btn = row.querySelector('.toggle-children');
        if (!btn) return;

        e.preventDefault();
        toggleNode(btn);
    });

    function toggleNode(btn) {
        const id     = btn.dataset.id;
        const isOpen = btn.dataset.expanded === '1';

        if (isOpen) {
            collapseBranch(id);
            setToggleState(btn, false);
        } else {
            expandBranch(id);
            setToggleState(btn, true);
        }
    }

    // Show ONLY the direct children of parentId (one level)
    function expandBranch(parentId) {
        document.querySelectorAll('tr[data-parent="' + parentId + '"]')
            .forEach(function (r) { r.style.display = ''; });
    }

    // Hide direct children AND everything underneath them, resetting icons
    function collapseBranch(parentId) {
        document.querySelectorAll('tr[data-parent="' + parentId + '"]')
            .forEach(function (r) {
                r.style.display = 'none';

                const childBtn = r.querySelector('.toggle-children');
                if (childBtn) setToggleState(childBtn, false);

                // Recurse into the child's own subtree
                if (r.dataset.id) collapseBranch(r.dataset.id);
            });
    }

    function setToggleState(btn, open) {
        btn.dataset.expanded = open ? '1' : '0';
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        btn.classList.toggle('btn-outline-danger',  open);
        btn.classList.toggle('btn-outline-primary', !open);

        const icon = btn.querySelector('i');
        if (icon) icon.className = open ? 'fa fa-minus-circle' : 'fa fa-plus-circle';
    }

    // ------- Auto-update "To Date" minimum based on "From Date" -------
    const fromDateInput = document.getElementById('from_date');
    const toDateInput   = document.getElementById('to_date');

    if (fromDateInput && toDateInput) {
        fromDateInput.addEventListener('change', function () {
            toDateInput.min = this.value;
            if (toDateInput.value < this.value) {
                toDateInput.value = this.value;
            }
        });
        toDateInput.min = fromDateInput.value;
    }
});
</script>

<style>
    .equal-input {
        width: 100%;
        height: 40px;
    }

    .text-danger { color: #dc3545 !important; }
    .text-success { color: #198754 !important; }
    .text-warning { color: #ffc107 !important; }
    .text-primary { color: #0d6efd !important; }

    /* Hierarchical view styles */
    .account-level-0 { padding-left: 10px; }
    .account-level-1 { padding-left: 30px; }
    .account-level-2 { padding-left: 50px; }
    .account-level-3 { padding-left: 70px; }
    .account-level-4 { padding-left: 90px; }

    .toggle-children {
        background: none;
        border: 1px solid #6c757d;
        padding: 2px 8px;
        margin-right: 8px;
        cursor: pointer;
        border-radius: 4px;
        font-size: 12px;
        width: 30px;
        height: 25px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .toggle-children:hover {
        background-color: #e9ecef;
        transform: scale(1.05);
    }

    .toggle-children.btn-outline-danger  { border-color: #dc3545; color: #dc3545; }
    .toggle-children.btn-outline-primary { border-color: #0d6efd; color: #0d6efd; }

    .hierarchical-row {
        cursor: pointer;
        transition: background-color 0.2s;
    }

    .hierarchical-row:hover {
        background-color: #f8f9fa !important;
    }

    .transaction-row {
        background-color: #fefefe;
        font-size: 0.9em;
    }

    .transaction-row:hover {
        background-color: #f8f9fa;
    }

    .fa-folder      { color: #ffc107; margin-right: 8px; }
    .fa-file        { color: #6c757d; margin-right: 8px; }
    .fa-arrow-right { color: #0dcaf0; margin-right: 5px; }
</style>
@endsection