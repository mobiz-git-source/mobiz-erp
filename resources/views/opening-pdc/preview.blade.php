@extends('layouts.layout')

@section('title', 'Preview Opening PDC Import')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Import preview - customer PDCs</h1></div><div class="mz-right"></div></div>
      <div class="mz-card skin-body">
                

                @if(count($preview) > 0)
                    {{-- Fixed form with hidden preview data --}}
                    <form action="{{ route('opening-pdc.importConfirm') }}" method="POST">
                        @csrf
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <input type="hidden" name="preview" value="{{ htmlspecialchars(json_encode($preview), ENT_QUOTES, 'UTF-8') }}">

                        <div class="table-responsive" style="max-height:600px; overflow:auto;">
                            <table class="table table-bordered table-striped" id="previewTable">
                                <thead class="table-light" style="position: sticky; top:0; z-index: 10;">
                                    <tr>
                                        <th>Row</th>
                                        <th>Partner</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Reference No</th>
                                        <th class="text-end">Amount</th>
                                        <th>Cheque No</th>
                                        <th>Cheque Date</th>
                                        <th>Bank</th>
                                        <th>Remarks</th>
                                        <th>Status</th>
                                        <th>Errors</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($preview as $row)
                                        <tr @if($row['status'] === 'Error') class="table-danger" @endif>
                                            <td>{{ $row['row'] }}</td>
                                            <td>{{ $row['partner'] }}</td>
                                            <td>{{ $row['type'] }}</td>
                                            <td>{{ $row['date'] }}</td>
                                            <td>{{ $row['reference'] ?? '-' }}</td>
                                            <td class="text-end">{{ number_format($row['amount'] ?? 0, 2) }}</td>
                                            <td>{{ $row['cheque_no'] }}</td>
                                            <td>{{ $row['cheque_date'] }}</td>
                                            <td>{{ $row['bank'] }}</td>
                                            <td>{{ $row['remarks'] }}</td>
                                            <td>{{ $row['status'] }}</td>
                                            <td>
                                                @if(!empty($row['errors']))
                                                    <ul class="mb-0">
                                                        @foreach($row['errors'] as $error)
                                                            <li>{{ $error }}</li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            @if(!collect($preview)->contains(fn($r) => $r['status'] === 'Error'))
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-check"></i> Confirm Import
                                </button>
                            @else
                                <div class="alert alert-warning">
                                    Fix the errors in Excel and upload again to enable import.
                                </div>
                            @endif
                            <a href="{{ route('opening-pdc-customer.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                @else
                    <div class="alert alert-warning">No data to preview.</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection