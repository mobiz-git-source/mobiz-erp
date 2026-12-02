@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Record Rejoining</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <table class="table table-sm table-bordered mb-4">
                        <tbody>
                            <tr>
                                <th style="width:38%">Employee</th>
                                <td>{{ $payroll->name }}</td>
                            </tr>
                            <tr>
                                <th>Reference No</th>
                                <td>{{ $leave->invoice_no ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>Invoice No</th>
                                <td>{{ $leave->ref_no ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>Leave type</th>
                                <td>{{ $leave->leaveType->name ?? 'Annual Leave' }}</td>
                            </tr>
                            <tr>
                                <th>Leave period</th>
                                <td>{{ sys_date($leave->from_date) }} &ndash; {{ sys_date($leave->to_date) }} ({{ $leave->no_of_days }} days)</td>
                            </tr>
                            <tr>
                                <th>Expected return</th>
                                <td>{{ sys_date($expectedReturn->toDateString()) }}</td>
                            </tr>
                            <tr>
                                <th>Salary already calculated up to</th>
                                <td>{{ sys_date($calculatedThrough->toDateString()) }} <span class="text-muted">({{ $calculatedReason }})</span></td>
                            </tr>
                        </tbody>
                    </table>

                    @if($earliest->gt($today))
                        <div class="alert alert-warning mb-0">
                            Rejoining can be recorded from <b>{{ sys_date($earliest->toDateString()) }}</b> onwards, once the employee has actually returned.
                            @if($isAnnual)
                                Until it is recorded, this employee's salary is not calculated.
                            @endif
                        </div>
                    @else
                        <form method="POST" action="{{ route('payroll.leave.rejoin.store', $leave->id) }}" id="rejoinForm">
                            @csrf

                            <div class="form-group">
                                <label for="rejoin_date">Rejoin date <span class="text-danger">*</span></label>
                                <input type="date" name="rejoin_date" id="rejoin_date" class="form-control"
                                       style="max-width:240px"
                                       min="{{ $earliest->toDateString() }}" max="{{ $today->toDateString() }}"
                                       value="{{ old('rejoin_date') }}" required>
                                <small class="form-text text-muted">
                                    Earliest allowed: {{ sys_date($earliest->toDateString()) }}. Dates in a period that is already calculated are not accepted,
                                    and the date cannot be in the future.
                                </small>
                            </div>

                            <div id="onTimeNote" class="alert alert-success py-2" style="display:none">
                                Returned on the expected date &ndash; nothing else to record.
                            </div>

                            <div id="gapBox" class="alert alert-warning" style="display:none">
                                <div class="mb-2">
                                    He returned after the leave ended. <b id="gapDays"></b> day(s)
                                    (<span id="gapFrom"></span> &ndash; <span id="gapTo"></span>) will be recorded as unpaid leave,
                                    so the next payroll deducts them instead of paying them as worked days.
                                </div>
                                <label for="gap_leave_type_id" class="mb-1">Record these days as</label>
                                <select name="gap_leave_type_id" id="gap_leave_type_id" class="form-control" style="max-width:320px">
                                    @foreach($unpaidTypes as $type)
                                        <option value="{{ $type->id }}"
                                            {{ (old('gap_leave_type_id', $defaultUnpaidTypeId) == $type->id) ? 'selected' : '' }}>
                                            {{ $type->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if($unpaidTypes->isEmpty())
                                    <div class="text-danger mt-2">
                                        No leave type with leave fraction 1 (fully unpaid) exists. Create one under Leave Types first.
                                    </div>
                                @endif
                            </div>

                            <button type="submit" class="btn btn-primary" id="saveBtn">Save rejoining</button>
                            <a href="{{ route('payroll.leave.application', ['status' => $leave->status, 'payroll_id' => $leave->payroll_id]) }}" class="btn btn-secondary ml-2">Cancel</a>
                        </form>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
(function () {
    var input = document.getElementById('rejoin_date');
    if (!input) return;

    var expectedReturn = "{{ $expectedReturn->toDateString() }}"; // leave end + 1 day
    var gapBox  = document.getElementById('gapBox');
    var onTime  = document.getElementById('onTimeNote');
    var saveBtn = document.getElementById('saveBtn');
    var noUnpaidTypes = {{ $unpaidTypes->isEmpty() ? 'true' : 'false' }};

    function parse(d) { return new Date(d + 'T00:00:00'); }
    function fmt(d) {
        var dd = String(d.getDate()).padStart(2, '0');
        var mm = String(d.getMonth() + 1).padStart(2, '0');
        return dd + '-' + mm + '-' + d.getFullYear();
    }

    function refresh() {
        gapBox.style.display = 'none';
        onTime.style.display = 'none';
        saveBtn.disabled = false;
        if (!input.value) return;

        var rejoin = parse(input.value);
        var expected = parse(expectedReturn);
        var days = Math.round((rejoin - expected) / 86400000);

        if (days > 0) {
            var gapEnd = new Date(rejoin.getTime() - 86400000);
            document.getElementById('gapDays').textContent = days;
            document.getElementById('gapFrom').textContent = fmt(expected);
            document.getElementById('gapTo').textContent = fmt(gapEnd);
            gapBox.style.display = 'block';
            if (noUnpaidTypes) saveBtn.disabled = true;
        } else if (days === 0) {
            onTime.style.display = 'block';
        }
    }

    input.addEventListener('change', refresh);
    input.addEventListener('input', refresh);
    refresh();
})();
</script>
@endsection
