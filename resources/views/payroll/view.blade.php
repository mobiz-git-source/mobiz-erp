@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root {
        --pr-ink:        #1e1b3a;
        --pr-primary:    #4f46c7;
        --pr-primary-50: #f0eefb;
        --pr-primary-100:#e4e0f7;
        --pr-line:       #e7e5f0;
        --pr-muted:      #7c7a92;
        --pr-bg:         #f8f8fc;
        --pr-allow:      #0d9367;
        --pr-allow-bg:   #e9f9f2;
        --pr-ded:        #d64545;
        --pr-ded-bg:     #fcecec;
        --pr-warn-bg:    #fff6e0;
        --pr-warn:       #a3730a;
    }

    body, .content-wrapper { font-family: 'Nunito', system-ui, -apple-system, sans-serif; color: var(--pr-ink); }
    h4.card-title, h5 { font-family: 'Nunito', sans-serif; font-weight: 700; }

    .view-wrap { position: relative; }
    .back-fab {
        position: absolute; top: 4px; right: 4px; width: 38px; height: 38px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center; background: #fff;
        border: 1px solid var(--pr-line); color: var(--pr-muted); font-size: 1.1rem;
        transition: all .15s ease; text-decoration: none; z-index: 2;
    }
    .back-fab:hover { background: var(--pr-primary-50); border-color: var(--pr-primary); color: var(--pr-primary); }

    .card { border: 1px solid var(--pr-line); border-radius: 14px; box-shadow: 0 1px 2px rgba(30,27,58,.04); }

    /* Profile summary */
    .profile-header { display: flex; align-items: center; gap: 1rem; padding: 1.1rem 1.25rem; background: var(--pr-bg); border-bottom: 1px solid var(--pr-line); border-radius: 14px 14px 0 0; }
    .profile-photo { width: 64px; height: 64px; border-radius: 12px; object-fit: cover; border: 1px solid var(--pr-line); background: #fff; }
    .profile-photo-placeholder {
        width: 64px; height: 64px; border-radius: 12px; background: var(--pr-primary-100); color: var(--pr-primary);
        display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.3rem; flex-shrink: 0;
    }
    .profile-name { font-size: 1.15rem; font-weight: 800; margin: 0; }
    .profile-code { font-size: .8rem; color: var(--pr-muted); }

    .pill { font-size: .68rem; font-weight: 700; letter-spacing: .02em; padding: .3em .75em; border-radius: 20px; display: inline-block; }
    .pill-active   { background: var(--pr-allow-bg); color: var(--pr-allow); }
    .pill-inactive { background: var(--pr-ded-bg);   color: var(--pr-ded); }
    .pill-employee { background: var(--pr-primary-50); color: var(--pr-primary); }
    .pill-leased   { background: var(--pr-warn-bg); color: var(--pr-warn); }

    .field-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem 1.5rem; padding: 1.25rem; }
    .field-item { min-width: 0; }
    .field-label { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; color: var(--pr-muted); margin-bottom: .15rem; }
    .field-value { font-size: .9rem; font-weight: 600; word-break: break-word; }
    .field-value.muted { color: var(--pr-muted); font-weight: 400; font-style: italic; }

    /* Tabs - indigo underline, matching the rest of the payroll design system */
    .nav-tabs { border-bottom: 1px solid var(--pr-line); gap: .25rem; margin-top: 1.25rem; }
    .nav-tabs .nav-link {
        border: none; color: var(--pr-muted); font-weight: 700; font-size: .85rem;
        padding: .65rem 1.1rem; border-bottom: 2px solid transparent; border-radius: 0;
    }
    .nav-tabs .nav-link.active { color: var(--pr-primary); border-bottom: 2px solid var(--pr-primary); background: transparent; }
    .tab-content { border: 1px solid var(--pr-line); border-top: none; border-radius: 0 0 12px 12px; padding: 1.25rem; background: #fff; }

    table.table thead { background: var(--pr-primary); }
    table.table thead th { color: #fff; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; border: none; padding: .7rem .9rem; }
    table.table tbody td { padding: .55rem .9rem; vertical-align: middle; border-color: var(--pr-line); font-size: .85rem; }
    table.table tbody tr:hover { background: var(--pr-bg); }

    .empty-note { color: var(--pr-muted); font-style: italic; padding: 1rem 0; }

    .btn { border-radius: 8px; font-weight: 600; font-size: .8rem; }
    .btn-primary { background: var(--pr-primary); border-color: var(--pr-primary); }

    .audit-row { display: flex; align-items: center; gap: 1rem; padding: .7rem 0; border-bottom: 1px solid var(--pr-line); }
    .audit-row:last-child { border-bottom: none; }
    .audit-field-chip { font-size: .65rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; background: var(--pr-primary-50); color: var(--pr-primary); padding: .15rem .5rem; border-radius: 5px; flex-shrink: 0; }
    .audit-values { flex: 1 1 auto; font-size: .85rem; }
    .audit-meta { flex-shrink: 0; text-align: right; font-size: .75rem; color: var(--pr-muted); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Employee Details</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body view-wrap">

                    <a href="{{ route('payroll.index') }}" class="back-fab" title="Back to Payroll List">
                        <i class="mdi mdi-arrow-left"></i>
                    </a>

                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">{{ $message }}</div>
                    @endif

                    @php
                        $isManagement = auth()->user()->role && strtolower(auth()->user()->role->name) === 'management';
                        $initials = collect(explode(' ', trim($payroll->name)))->filter()->take(2)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                    @endphp

                    {{-- Profile summary --}}
                    <div class="card mb-4">
                        <div class="profile-header">
                            @if($payroll->photo)
                                <img src="{{ asset('storage/payroll_photos/' . $payroll->photo) }}" class="profile-photo">
                            @else
                                <div class="profile-photo-placeholder">{{ $initials ?: '?' }}</div>
                            @endif
                            <div>
                                <p class="profile-name">{{ $payroll->name }}</p>
                                <span class="profile-code">Code: {{ $payroll->code ?? 'N/A' }}</span>
                                &nbsp;
                                <span class="pill {{ strtolower($payroll->status) == 'active' ? 'pill-active' : 'pill-inactive' }}">{{ $payroll->status }}</span>
                                <span class="pill {{ $payroll->type == 'Leased' ? 'pill-leased' : 'pill-employee' }}">{{ $payroll->type }}</span>
                            </div>
                        </div>
                        <div class="field-grid">
                            <div class="field-item">
                                <div class="field-label">Department</div>
                                <div class="field-value {{ $payroll->department->name ?? false ? '' : 'muted' }}">{{ $payroll->department->name ?? 'Not set' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Designation</div>
                                <div class="field-value {{ $payroll->designation->name ?? false ? '' : 'muted' }}">{{ $payroll->designation->name ?? 'Not set' }}</div>
                            </div>
                            @if($payroll->type == 'Leased')
                                <div class="field-item">
                                    <div class="field-label">Supplier</div>
                                    <div class="field-value">{{ $payroll->supplier->name ?? 'N/A' }}</div>
                                </div>
                            @endif
                            <div class="field-item">
                                <div class="field-label">Contract Start Date</div>
                                <div class="field-value">{{ $payroll->contract_start_date ? \Carbon\Carbon::parse($payroll->contract_start_date)->format('d M Y') : '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Nationality</div>
                                <div class="field-value">{{ $payroll->nationality ?? '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Marital Status</div>
                                <div class="field-value">{{ $payroll->marital_status ?? '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Biometric Applicable</div>
                                <div class="field-value">{{ $payroll->biometric_applicable ?? 'No' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Assigned User</div>
                                <div class="field-value">{{ optional($assignedUser)->name ?? '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Blood Group</div>
                                <div class="field-value">{{ $payroll->blood_group ?? '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Official Contact</div>
                                <div class="field-value">{{ $payroll->contact_no ?? '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Personal Contact</div>
                                <div class="field-value">{{ $payroll->personal_contact_no ?? '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Email</div>
                                <div class="field-value">{{ $payroll->email ?? '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Address</div>
                                <div class="field-value">{{ $payroll->address ?? '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Personal Home Address</div>
                                <div class="field-value">{{ $payroll->personal_home_address ?? '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Emergency Contact</div>
                                <div class="field-value">{{ $payroll->emergency_contact_no ?? '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Medical Conditions</div>
                                <div class="field-value">{{ $payroll->medical_conditions ?: 'None reported' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">WPS Entity</div>
                                <div class="field-value">{{ optional($wpsEntity)->name ?? '—' }}</div>
                            </div>
                            <div class="field-item">
                                <div class="field-label">Payment Source</div>
                                <div class="field-value">{{ optional($paymentSourceBank)->name ?? '—' }}</div>
                            </div>
                        </div>
                    </div>

                    {{-- Tabs --}}
                    <ul class="nav nav-tabs" id="viewTab" role="tablist">
                        @if($payroll->confidential == 'No' || $isManagement)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#salary" type="button" role="tab">Salary Details</button>
                        </li>
                        @endif
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ ($payroll->confidential == 'No' || $isManagement) ? '' : 'active' }}" data-bs-toggle="tab" data-bs-target="#leave" type="button" role="tab">Leave Details</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#documents" type="button" role="tab">Documents</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#payslip" type="button" role="tab">Pay Slip</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#onetime" type="button" role="tab">One Time Allowance</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#deduction" type="button" role="tab">Deduction</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#shift" type="button" role="tab">Shift</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#statushistory" type="button" role="tab">Status History</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#audit" type="button" role="tab">Audit</button>
                        </li>
                    </ul>

                    <div class="tab-content">

                        @if($payroll->confidential == 'No' || $isManagement)
                        <div class="tab-pane fade show active" id="salary" role="tabpanel">
                            @forelse ($payroll->salary as $salary)
                                <div class="table-responsive mb-3">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Calculation Type</th>
                                                <th>Basic Amount</th>
                                                <th>Hourly Rate</th>
                                                <th>OT Applicable</th>
                                                <th>OT Rate</th>
                                                <th>Total</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>{{ $salary->calculation_type }}</td>
                                                <td>{{ number_format($salary->basic_amount,  $currencyDecimals) }}</td>
                                                <td>{{ number_format($salary->hourly_rate,  $currencyDecimals) }}</td>
                                                <td>{{ $salary->ot_applicable }}</td>
                                                <td>{{ number_format($salary->ot_rate,  $currencyDecimals) }}</td>
                                                <td>{{ number_format($salary->total,  $currencyDecimals) }}</td>
                                                <td>
                                                    <a href="{{ route('payroll.allowance.view', $salary->id) }}" class="btn btn-sm btn-primary">View Allowances</a>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            @empty
                                <div class="empty-note">No salary record found.</div>
                            @endforelse
                        </div>
                        @endif

                        <div class="tab-pane fade {{ ($payroll->confidential == 'No' || $isManagement) ? '' : 'show active' }}" id="leave" role="tabpanel">
                            @if($payroll->leaves->count())
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Leave Type</th>
                                                <th>No of Days</th>
                                                <th>From</th>
                                                <th>To</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($payroll->leaves as $leave)
                                                <tr>
                                                    <td>{{ $leave->leaveType->name ?? 'N/A' }}</td>
                                                    <td>{{ $leave->no_of_days }}</td>
                                                    <td>{{ $leave->from_date }}</td>
                                                    <td>{{ $leave->to_date }}</td>
                                                    <td>{{ $leave->status }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="empty-note">No leave records found.</div>
                            @endif
                        </div>

                        <div class="tab-pane fade" id="documents" role="tabpanel">
                            @if($payroll->documents->count())
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Type</th>
                                                <th>Reference No</th>
                                                <th>Issue Date</th>
                                                <th>Expired Date</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($payroll->documents as $doc)
                                                <tr>
                                                    <td><b>{{ ($dmsTypeNames ?? collect())[$doc->type_id] ?? '—' }}</b></td>
                                                    <td>{{ $doc->reference_no ?: '—' }}</td>
                                                    <td>{{ $doc->issue_date ? sys_date($doc->issue_date) : '—' }}</td>
                                                    <td>
                                                        {{ $doc->expired_date ? sys_date($doc->expired_date) : '—' }}
                                                        @if($doc->expired_date && \Carbon\Carbon::parse($doc->expired_date)->isPast())
                                                            <span class="pill pill-inactive">Expired</span>
                                                        @elseif($doc->expired_date && \Carbon\Carbon::parse($doc->expired_date)->lte(now()->addDays(30)))
                                                            <span class="pill pill-leased">Expires soon</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $doc->status }}</td>
                                                    <td>
                                                        <a href="{{ route('payroll.document.attachment.view', $doc->id) }}" class="btn btn-sm btn-primary">View Attachments</a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="empty-note">No documents found.</div>
                            @endif
                        </div>

                        <div class="tab-pane fade" id="payslip" role="tabpanel">
                            @include('payroll._payslips')
                        </div>

                        <div class="tab-pane fade" id="onetime" role="tabpanel">
                            @if($payrollOneTimeAllowance->count())
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Effective Date</th>
                                                <th>Amount</th>
                                                <th>Narration</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($payrollOneTimeAllowance as $onetime)
                                                <tr>
                                                    <td>{{ sys_date($onetime->date) }}</td>
                                                    <td>{{ number_format($onetime->amount,  $currencyDecimals) }}</td>
                                                    <td title="{{ preg_replace_callback('/\b(\d{4}-\d{2}-\d{2})\b/', fn ($m) => sys_date($m[1]), (string) $onetime->narration) }}" style="max-width:400px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ preg_replace_callback('/\b(\d{4}-\d{2}-\d{2})\b/', fn ($m) => sys_date($m[1]), (string) $onetime->narration) }}</td>
                                                    <td>
                                                        <span class="pill {{ $onetime->status == 'Posted' ? 'pill-active' : 'pill-employee' }}">{{ $onetime->status }}</span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="empty-note">No one-time allowances found.</div>
                            @endif
                        </div>

                        <div class="tab-pane fade" id="deduction" role="tabpanel">
                            @if($payrollDeduction->count())
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Effective Date</th>
                                                <th>Amount</th>
                                                <th>Narration</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($payrollDeduction as $dedu)
                                                <tr>
                                                    <td>{{ sys_date($dedu->date) }}</td>
                                                    <td class="text-danger">&minus;{{ number_format($dedu->amount, $currencyDecimals) }}</td>
                                                    <td title="{{ preg_replace_callback('/\b(\d{4}-\d{2}-\d{2})\b/', fn ($m) => sys_date($m[1]), (string) $dedu->narration) }}" style="max-width:400px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ preg_replace_callback('/\b(\d{4}-\d{2}-\d{2})\b/', fn ($m) => sys_date($m[1]), (string) $dedu->narration) }}</td>
                                                    <td>
                                                        <span class="pill {{ $dedu->status == 'Posted' ? 'pill-active' : 'pill-employee' }}">{{ $dedu->status }}</span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="empty-note">No deductions found.</div>
                            @endif
                        </div>

                        <div class="tab-pane fade" id="shift" role="tabpanel">
                            @if($embShiftLink->count())
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr><th>Shift</th></tr>
                                        </thead>
                                        <tbody>
                                            @foreach($embShiftLink as $shiftRow)
                                                @php $shift = $shiftMaster->firstWhere('id', $shiftRow->shift_master_id); @endphp
                                                <tr>
                                                    <td>{{ $shift->name ?? 'N/A' }} @if($shift) (Time: {{ $shift->start_time }} to {{ $shift->end_time }}) @endif</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="empty-note">No shift assigned.</div>
                            @endif
                        </div>

                        <div class="tab-pane fade" id="statushistory" role="tabpanel">
                            @if($statusHistory->count())
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Effective Date</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($statusHistory as $index => $history)
                                                <tr>
                                                    <td>{{ $index + 1 }}</td>
                                                    <td>{{ \Carbon\Carbon::parse($history->effective_date)->format('d M Y') }}</td>
                                                    <td>
                                                        <span class="pill {{ $history->status == 'Active' ? 'pill-active' : 'pill-inactive' }}">{{ $history->status }}</span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="empty-note">No status history found.</div>
                            @endif
                        </div>

                        <div class="tab-pane fade" id="audit" role="tabpanel">
                            @if($audits->isEmpty())
                                <div class="empty-note">No audit records found for this employee.</div>
                            @else
                                @foreach($audits as $audit)
                                    <div class="audit-row">
                                        <span class="audit-field-chip">{{ $audit->program ?? 'Payroll Master' }}</span>
                                        <div class="audit-values">
                                            {{ $audit->remarks }}
                                            @if(!empty($audit->internal_remarks))
                                                <span class="d-block text-muted" style="font-size:.75rem;" title="{{ $audit->internal_remarks }}">
                                                    {{ \Illuminate\Support\Str::limit($audit->internal_remarks, 80) }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="audit-meta">
                                            {{ \Carbon\Carbon::parse($audit->date . ' ' . $audit->time)->format('d M Y, h:i A') }}<br>
                                            by {{ $audit->changed_by }}
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>

                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection
