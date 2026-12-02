@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Payroll Leave Application</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <form method="GET" action="{{ route('payroll.leave.application') }}" class="mb-4">
                        <div class="row mz-filters">
                            <!-- Employee with Search -->
                            <div class="col-md-3">
                                <label>Employee</label>
                                <select name="payroll_id" class="form-control select2" id="employeeSearch">
                                    <option value="">-- All Employees --</option>
                                    @foreach($employees as $emp)
                                        <option value="{{ $emp->id }}" {{ request('payroll_id') == $emp->id ? 'selected' : '' }}>
                                            {{ $emp->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- From Date - No default -->
                            <div class="col-md-2">
                                <label>From Date</label>
                                <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
                            </div>

                            <!-- To Date - No default -->
                            <div class="col-md-2">
                                <label>To Date</label>
                                <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
                            </div>

                            <!-- Status Filter - Default Draft -->
                            <div class="col-md-2">
                                <label>Status</label>
                               <select name="status" class="form-control">
    <option value="" {{ request()->has('status') && request('status') == '' ? 'selected' : (!request()->has('status') ? 'selected' : '') }}>
        -- All Status --
    </option>

    <option value="Draft" {{ request('status') == 'Draft' || !request()->has('status') ? 'selected' : '' }}>
        Draft
    </option>

    <option value="Approved" {{ request('status') == 'Approved' ? 'selected' : '' }}>
        Approved
    </option>

    <option value="Approved-Annual" {{ request('status') == 'Approved-Annual' ? 'selected' : '' }}>
        Approved-Annual
    </option>

    <option value="Rejected" {{ request('status') == 'Rejected' ? 'selected' : '' }}>
        Rejected
    </option>

    <option value="Confirm" {{ request('status') == 'Confirm' ? 'selected' : '' }}>
        Confirm
    </option>
        <option value="Posted" {{ request('status') == 'Posted' ? 'selected' : '' }}>
        Posted
    </option>
    <option value="Cancelled" {{ request('status') == 'Cancelled' ? 'selected' : '' }}>
        Cancelled
    </option>
</select>
                            </div>
                             <!-- NEW: Search by Reference/Invoice No -->
        <div class="col-md-3">
            <label>Search (Ref/Invoice No)</label>
            <input type="text" name="search" class="form-control" placeholder="Enter reference or invoice no..." value="{{ request('search') }}">
        </div>

                            <!-- Submit -->
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary">Filter</button>
                                <a href="{{ route('payroll.leave.application') }}" class="btn btn-secondary ml-2">Reset</a>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th>Reference No</th>
                                    <th>Employee</th>
                                    <th>Leave Type</th>
                                    <th>From</th>
                                    <th>To</th>
                                    <th>Rejoined</th>
                                    <th>No. of Days</th>
                                    <th>Status</th>
                                    <th>Invoice No</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($leaves as $leave)
                                    <tr>
                                        <td>{{ $leave->invoice_no }}</td>
                                        <td>{{ $leave->payroll->name ?? '-' }}</td>
                                        <td>{{ $leave->leaveType->name ?? '-' }}</td>
                                        <td>{{ sys_date($leave->from_date) }}</td>
                                        <td>{{ sys_date($leave->to_date) }}</td>
                                        <td>
                                            @if($setup->annual_leave == $leave->leave_type_id && in_array($leave->status, ['Confirm', 'Posted']))
                                                @if(!empty($leave->rejoin_date))
                                                    {{ sys_date($leave->rejoin_date) }}
                                                @else
                                                    <span class="badge badge-warning" title="Salary is on hold until the rejoin date is recorded">Pending</span>
                                                @endif
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $leave->no_of_days }}</td>
                                        {{-- (2026-11-28) a cancelled leave shows who cancelled it and why on hover --}}
                                        <td @if($leave->status == 'Cancelled' && !empty($leave->cancel_note)) title="{{ $leave->cancel_note }}" style="cursor:help;" @endif>{{ $leave->status }}@if($leave->status == 'Cancelled' && !empty($leave->cancel_note)) <i class="fa fa-info-circle text-muted"></i>@endif</td>
                                        <td>{{ $leave->ref_no }}</td>
                                        <td>
                                            @if($leave->status == 'Draft')
                                                @if($leave->leaveType->name == 'Annual Leave')
                                                    <a href="{{ route('payroll.leave.annual.approve.view', $leave->id) }}" class="btn btn-sm btn-warning">
                                                        Approve
                                                    </a>
                                                @else
                                                    <form method="POST" action="{{ route('payroll.leave.status.single', $leave->id) }}" style="display:inline-block;">
                                                        @csrf
                                                        <input type="hidden" name="status" value="Approved">
                                                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Are you sure you want to approve this leave?')">Approve</button>
                                                    </form>
                                                @endif
                                                
                                                <form method="POST" action="{{ route('payroll.leave.status.update', $leave->id) }}" style="display:inline-block;">
                                                    @csrf
                                                    <input type="hidden" name="status" value="Rejected">
                                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to reject this leave?')">Reject</button>
                                                </form>
                                            @endif

                                            {{-- (2026-11-27) cancel an approved leave no payroll has used yet (e.g. to apply annual leave instead) --}}
                                            @if($leave->status == 'Approved' && $setup->annual_leave != $leave->leave_type_id)
                                                <form method="POST" action="{{ route('payroll.leave.cancel', $leave->id) }}" style="display:inline-block;"
                                                      onsubmit="var r = prompt('Why is leave {{ $leave->invoice_no }} cancelled? (e.g. to be taken as annual leave)'); if (!r || !r.trim()) return false; this.reason.value = r.trim(); return true;">
                                                    @csrf
                                                    <input type="hidden" name="reason" value="">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Cancel leave</button>
                                                </form>
                                            @endif

                                            @if($leave->status == 'Approved-Annual')
                                                <form method="POST" action="{{ route('payroll.leave.annual.approve', $leave->id) }}" style="display:inline-block;">
                                                    @csrf
                                                    <input type="hidden" name="status" value="Confirm">
                                                    <input type="hidden" name="employee_id" value="{{ $leave->payroll->id ?? '' }}">
                                                    <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Are you sure you want to Confirm this leave?')">Confirm</button>
                                                </form>
                                            @endif

                                            @if($setup->annual_leave == $leave->leave_type_id && in_array($leave->status, ['Confirm', 'Posted']) && empty($leave->rejoin_date))
                                                <a href="{{ route('payroll.leave.rejoin.view', $leave->id) }}" class="btn btn-sm btn-info">
                                                    Rejoin
                                                </a>
                                            @endif

                                            @if($setup->annual_leave == $leave->leave_type_id)
                                                <a href="{{ route('payroll.leave.annual.print', $leave->id) }}" class="btn btn-sm btn-warning" target="_blank">
                                                    Print
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center">No leaves found.</td>
                                    </tr>
                                @endforelse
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
<!-- Include Select2 CSS and JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
        $('#employeeSearch').select2({
            placeholder: 'Search employee...',
            allowClear: true,
            width: '100%'
        });
    });

    var selectAll = document.getElementById('select-all');
    if (selectAll) {
        selectAll.onclick = function() {
            const checkboxes = document.querySelectorAll('input[name="leave_ids[]"]');
            checkboxes.forEach(checkbox => checkbox.checked = this.checked);
        };
    }
</script>
@endsection














