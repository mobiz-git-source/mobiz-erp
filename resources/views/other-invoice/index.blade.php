@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Invoice List</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('other-invoice.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if (session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if (session('info'))
                        <div class="alert alert-info">
                            {{ session('info') }}
                        </div>
                    @endif

                    <div class="table-responsive">
                        <a href="{{ url('/export-invoices') }}" class="btn btn-success mb-3">
                            <i class="fa fa-file-excel-o"></i> Export All to Excel
                        </a>
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th>Invoice Number</th>
                                    <th class="text-right">DR </th>
                                    <th class="text-right">CR </th>
                                    <!-- <th>Balance Amount</th> -->
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($invoice))
                                    @foreach($invoice as $key=>$pay)
                                        <tr id="">
                                            <td>{{1+$key}}</td>
                                            <td class="name" data-order="{{ $pay->invoice_date }}">{{ $pay->invoice_date ? sys_date($pay->invoice_date) : 'N/A' }}</td>
                                            <td class="name">
                                                {{ $pay->customer->name ?? 'N/A' }}
                                            </td>
                                            <td class="name">{{$pay->invoice_no}}</td>
                                            <td class="name text-right">{{number_format($pay->dr,$currencyDecimals?? 2)}}</td>
                                            <td class="name text-right">{{number_format($pay->cr,$currencyDecimals?? 2)}}</td>
                                            <!-- <td class="name">
                                                @php
                                                    $balance = $pay->balance_amount;
                                                    $badgeClass = $balance >= 0 ? 'badge-success' : 'badge-danger';
                                                @endphp
                                                <span >
                                                    {{number_format($balance, 2)}}
                                                </span>
                                            </td> -->
                                           
   <td>
    <form action="{{ route('other-invoice.delete', $pay->id) }}"
          method="POST"
          style="display:inline-block;"
          onsubmit="if (!confirm('Are you sure you want to delete this invoice?')) { return false; } this.querySelector('button[type=submit]').disabled = true;">
        @csrf
        @method('DELETE')
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        <button type="submit" class="btn btn-warning btn-sm">
            Delete
        </button>
    </form>
</td>
                                        </tr>
                                    @endforeach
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
    $(document).ready(function() {
        $('#value-table').DataTable({
            language: { emptyTable: "Sorry, No Records found!" }
        });
    });
</script>
@endsection