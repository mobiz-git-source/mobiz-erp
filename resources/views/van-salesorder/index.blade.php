@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .filter-card {
        background: #f8f9fc;
        border: 1px solid #e3e6f0;
        border-radius: 6px;
        padding: 12px 14px;
        margin-bottom: 14px;
    }
    .filter-card .form-group { margin-bottom: 0; }
    .filter-card label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #6c757d;
        font-weight: 600;
        margin-bottom: 4px;
    }
    #value-table th, #value-table td {
        vertical-align: middle !important;
        font-size: 13px;
    }
    #value-table thead th {
        white-space: nowrap;
    }
    .text-right { text-align: right; }
    .status-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        background: #e6f4ea;
        color: #1e7e34;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Orders</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('sales-order.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    {{-- Header --}}
                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-success"><p class="mb-0">{{ $message }}</p></div>
                    @endif
                    @if($message = Session::get('error'))
                        <div class="alert alert-danger"><p class="mb-0">{{ $message }}</p></div>
                    @endif

                    {{-- Filters --}}
                    <!-- <form method="GET" action="{{ route('sales-order.index') }}">
                        <div class="filter-card">
                            <div class="row mz-filters">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>SO No</label>
                                        <input type="text" name="so_no" class="form-control"
                                               value="{{ request('so_no') }}" placeholder="Search SO No">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>User</label>
                                        <select name="user_id" class="form-control">
                                            <option value="">All Users</option>
                                            @foreach($users as $u)
                                                <option value="{{ $u->id }}"
                                                    {{ request('user_id') == $u->id ? 'selected' : '' }}>
                                                    {{ $u->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>From Date</label>
                                        <input type="date" name="from_date" class="form-control"
                                               value="{{ request('from_date') }}">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>To Date</label>
                                        <input type="date" name="to_date" class="form-control"
                                               value="{{ request('to_date') }}">
                                    </div>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <div class="form-group w-100">
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="fa fa-search"></i> Search
                                        </button>
                                        <a href="{{ route('sales-order.index') }}"
                                           class="btn btn-secondary btn-sm">
                                            <i class="fa fa-refresh"></i> Reset
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form> -->

                    {{-- Table --}}
                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>SO No</th>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th>Customer PO</th>
                                    <th>User</th>
                                    <th class="text-right">Total</th>
                                    <th class="text-right">Discount</th>
                                    <th class="text-right">Vat</th>
                                    <th class="text-right">Round off</th>
                                    <th class="text-right">Grand Total</th>
                                    <!-- <th>Status</th> -->
                                    <!-- <th>Action</th> -->
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($results))
                                    @foreach($results as $key => $res)
                                        <tr>
                                            {{-- (2026-12-01) the order number opens the order page; the printer icon its print --}}
                                            <td style="white-space:nowrap"><a href="{{ url('van-salesorder/' . $res->id . '/view') }}"><b>{{ $res->invoice_no }}</b></a>
                                                <a href="{{ url('van-salesorder/' . $res->id . '/print') }}" target="_blank" title="Print" style="margin-left:6px;color:#6b7280"><i class="mdi mdi-printer"></i></a></td>
                                            <td>{{ sys_date($res->in_date) }}</td>
                                            <td>{{ $res->customerr->name ?? '' }}</td>
                                            <td>{{ $res->po_reference }}{{-- (2026-11-18) was Van: not used for sales orders --}}</td>
                                            <td>
                                                @if($res->user && count($res->user))
                                                    @foreach($res->user as $u)
                                                        {{ $u->name }}@if(!$loop->last), @endif
                                                    @endforeach
                                                @endif
                                            </td>
                                            <td class="text-right">{{ number_format($res->total, $currencyDecimals ?? 2) }}</td>
                                            <td class="text-right">{{ number_format($res->discount, $currencyDecimals ?? 2) }}</td>
                                            <td class="text-right">{{ number_format($res->total_tax, $currencyDecimals ?? 2) }}</td>
                                            <td class="text-right">{{ number_format($res->round_off, $currencyDecimals ?? 2) }}</td>
                                            <td class="text-right"><strong>{{ number_format($res->grand_total, $currencyDecimals ?? 2) }}</strong>
                                                {{-- (2026-11-18) an order in another currency: its code, and the amount in the company currency --}}
                                                @if(!empty($fxCodes[$res->currency_id ?? 0]))
                                                    <span style="display:inline-block;margin-left:4px;padding:0 6px;border-radius:999px;background:#eef2ff;color:#3730a3;font-size:.68rem;font-weight:800">{{ $fxCodes[$res->currency_id] }}</span>
                                                    <div style="font-size:.7rem;color:#6b7280">≈ {{ number_format((float) $res->grand_total * (float) ($res->exchange_rate ?: 0), $currencyDecimals ?? 2) }} {{ $fxBase }}</div>
                                                @endif
                                            </td>
                                            <!-- <td><span class="status-badge">Active</span></td> -->
                                            <!-- <td>
                                               
                                                <a class="btn btn-minier btn-warning btn-sm"
                                                   href="{{ url('sales-order/'.$res->id.'/edit') }}" title="Edit">
                                                    Edit
                                                </a>
                                            </td> -->
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="12" class="text-center">Sorry, No Records found!</td>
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
<script>
    $(document).ready(function () {
 $('#value-table').DataTable({
            "order": [[0, "desc"]], // Sort by date column
           
        }); 
    });
</script>
@endsection