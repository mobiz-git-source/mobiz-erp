{{-- resources/views/jobs/invoice-draft-list.blade.php --}}
@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Draft Invoices</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('jobs.index') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <strong>Validation Error!</strong>
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          @endif

          @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <strong>Error!</strong> {{ session('error') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          @endif

          @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              {{ session('success') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          @endif

          @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
              {{ session('warning') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          @endif

          <div class="table-responsive">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Invoice #</th>
                  <th>Date</th>
                  <th>Customer</th>
                  <th style="text-align:right">Grand Total</th>
                  <th>Status</th>
                  <th>Created By</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($invoices as $invoice)
                <tr>
                  <td>{{ $invoice->invoice_no }}</td>
                  <td>{{ sys_date($invoice->in_date) }}</td>
                  <td>{{ $invoice->cust->name ?? 'N/A' }}</td>
                  <td style="text-align:right">{{ number_format($invoice->grand_total,$currencyDecimals ?? 2) }}</td>
                  <td>
                    <span class="badge badge-warning">Draft</span>
                  </td>
                  <td>{{ $invoice->userdata->name ?? 'N/A' }}</td>
                  <td>
                    <a href="{{ route('invoices.view', $invoice->id) }}" class="btn btn-sm btn-info">
                      <i class="mdi mdi-eye"></i> View & Confirm
                    </a>
                  </td>
                </tr>
                @empty
                <tr>
                  <td colspan="7" class="text-center">No draft invoices found.</td>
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