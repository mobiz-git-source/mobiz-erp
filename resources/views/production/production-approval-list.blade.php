@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

{{-- Same main-panel/content-wrapper wrapper as invoice-approval-list.blade.php -
     without it the content renders at a fixed, narrow width instead of
     filling the page. --}}
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Production Approvals</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <h4 class="card-title">| Production Approvals</h4>
                    <p class="card-description">
                        Productions sent for your approval because the component cost deviated more than the
                        allowed limit from the last confirmed production of the same product. Nothing has been
                        saved or posted for these yet - open a production to review it in full before approving
                        or rejecting.
                    </p>

                    @if (session('error'))
                        <div class="alert alert-danger">
                            <strong>Error:</strong> {{ session('error') }}
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table" id="approvalTable">
                            <thead>
                                <tr>
                                    <th>Production No</th>
                                    <th>Date</th>
                                    <th>Product</th>
                                    <th class="text-end text-right">Quantity</th>
                                    <th>Reason</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pending as $production)
                                    <tr>
                                        <td>{{ $production->invoice_no }}</td>
                                        <td>{{ \Carbon\Carbon::parse($production->in_date)->format('d-M-Y') }}</td>
                                        <td>{{ optional($production->product)->name ?? '-' }}</td>
                                        <td class="text-end text-right">{{ number_format($production->quantity, 3) }}</td>
                                        <td>
                                            @if (($production->approval_reason ?? 'cost_deviation') === 'cost_deviation')
                                                Cost Deviation
                                            @else
                                                {{ $production->approval_reason }}
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('production.approval-view', $production->id) }}" class="btn btn-sm btn-primary">
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center">No productions are currently awaiting approval.</td>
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
