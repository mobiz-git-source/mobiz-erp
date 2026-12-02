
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
    }

    body, .content-wrapper { font-family: 'Nunito', system-ui, -apple-system, sans-serif; color: var(--pr-ink); }
    h4.card-title { font-family: 'Nunito', sans-serif; font-weight: 700; }

    .card { border: 1px solid var(--pr-line); border-radius: 14px; box-shadow: 0 1px 2px rgba(30,27,58,.04); }

    .list-toolbar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem; margin-bottom: 1rem; }
    .btn { border-radius: 8px; font-weight: 600; font-size: .82rem; }
    .btn-primary { background: var(--pr-primary); border-color: var(--pr-primary); }
    .btn-primary:hover { background: #3f3899; border-color: #3f3899; }
    .btn-outline-success { color: var(--pr-allow); border-color: var(--pr-allow-bg); }
    .btn-outline-success:hover { background: var(--pr-allow-bg); color: var(--pr-allow); border-color: var(--pr-allow-bg); }

    #value-table { width: 100% !important; }
    #value-table thead { background: var(--pr-primary); }
    #value-table thead th { color: #fff; font-size:var(--mz-th-size); font-weight: 700; text-transform: uppercase; letter-spacing: .03em; border: none; padding: .8rem 1rem; }
    #value-table td { padding: .6rem 1rem; vertical-align: middle; border-color: var(--pr-line); font-size: .875rem; }
    #value-table tbody tr:hover { background: var(--pr-bg); }

    .truncate-cell {
        display: inline-block; max-width: 220px; overflow: hidden;
        text-overflow: ellipsis; white-space: nowrap; vertical-align: middle;
    }

    /* Status / Type pill badges */
    .pill { font-size: .68rem; font-weight: 700; letter-spacing: .02em; padding: .3em .75em; border-radius: 20px; display: inline-block; }
    .pill-active   { background: var(--pr-allow-bg); color: var(--pr-allow); }
    .pill-inactive { background: var(--pr-ded-bg);   color: var(--pr-ded); }
    .pill-employee { background: var(--pr-primary-50); color: var(--pr-primary); }
    .pill-leased   { background: #fff6e0; color: #a3730a; }

    /* Icon action buttons - compact, consistent, tooltip on hover via title */
    .action-icon-btn {
        width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;
        border-radius: 8px; margin-right: .25rem; font-size: .95rem; border: 1px solid transparent;
        transition: all .15s ease;
    }
    .action-icon-btn.view   { background: var(--pr-primary-50); color: var(--pr-primary); }
    .action-icon-btn.view:hover   { background: var(--pr-primary); color: #fff; }
    .action-icon-btn.edit   { background: #fff6e0; color: #a3730a; }
    .action-icon-btn.edit:hover   { background: #a3730a; color: #fff; }
    .action-icon-btn.history{ background: var(--pr-comm-bg, #e7f8fb); color: #0a8fa8; }
    .action-icon-btn.history:hover{ background: #0a8fa8; color: #fff; }
    .action-icon-btn.audit  { background: #f1f2f4; color: var(--pr-muted); }
    .action-icon-btn.audit:hover  { background: var(--pr-muted); color: #fff; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Payroll List</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    <div class="list-toolbar">
                        
                        <div class="d-flex gap-2">
                            <a href="{{ route('payroll.export') }}" class="btn btn-outline-success btn-sm">
                                <i class="fa fa-file-excel-o"></i> Export Excel
                            </a>
                            <a href="{{ route('payroll.create') }}" class="btn btn-primary btn-sm">
                                <i class="mdi mdi-plus"></i> New Employee
                            </a>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Status</th>
                                    <th>Type</th>
                                    <th>Supplier</th>
                                    <th>Department</th>
                                    <th>Designation</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payrolls as $index => $payroll)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td><span class="truncate-cell" title="{{ $payroll->name }}">{{ $payroll->name }}</span></td>
                                        <td>
                                            <span class="pill {{ strtolower($payroll->status) == 'active' ? 'pill-active' : 'pill-inactive' }}">
                                                {{ $payroll->status }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="pill {{ $payroll->type == 'Leased' ? 'pill-leased' : 'pill-employee' }}">
                                                {{ $payroll->type }}
                                            </span>
                                        </td>
                                        <td>{{ $payroll->supplier->name ?? 'Employee' }}</td>
                                        <td><span class="truncate-cell" title="{{ $payroll->department->name ?? '' }}">{{ $payroll->department->name ?? '' }}</span></td>
                                        <td><span class="truncate-cell" title="{{ $payroll->designation->name ?? '' }}">{{ $payroll->designation->name ?? '' }}</span></td>
                                        <td>
                                            <a href="{{ route('payroll.view', $payroll->id) }}" class="action-icon-btn view" title="View">
                                                <i class="mdi mdi-eye-outline"></i>
                                            </a>
                                            <a href="{{ route('payroll.edit', $payroll->id) }}" class="action-icon-btn edit" title="Edit">
                                                <i class="mdi mdi-pencil-outline"></i>
                                            </a>
                                            <a href="{{ route('payroll.history', $payroll->id) }}" class="action-icon-btn history" title="History">
                                                <i class="mdi mdi-history"></i>
                                            </a>
                                            @isset($employeeIdsWithAudit[$payroll->id])
                                                <a href="{{ route('payroll.audit', $payroll->id) }}" class="action-icon-btn audit" title="Audit Trail">
                                                    <i class="mdi mdi-clipboard-text-clock-outline"></i>
                                                </a>
                                            @endisset
                                        </td>
                                    </tr>
                                @empty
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
<script>
    $(document).ready( function () {
    $('#value-table').DataTable({
        autoWidth: false
    });
} );
</script>
@endsection

