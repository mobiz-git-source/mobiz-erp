@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Profit & Loss - Multi Month Comparison</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
        <div class="card-header bg-info text-white">
            <h3 class="mb-0">Profit & Loss - Multi Month Comparison</h3>
        </div>
        
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Section</th>
                            @foreach ($months as $m)
                                <th class="text-center">
                                    {{ \Carbon\Carbon::createFromFormat('Y-m', $m)->format('M Y') }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report as $sectionId => $sectionData)
                            <tr>
                                <td>
                                    @if ($sectionData['type'] == 'header')
                                        <strong>{{ $sectionData['title'] }}</strong>
                                    @else
                                        {{ $sectionData['title'] }}
                                    @endif
                                </td>
                                @foreach ($months as $m)
                                    <td class="text-end {{ $sectionData['values'][$m] < 0 ? 'text-danger' : '' }}">
                                        {{ number_format($sectionData['values'][$m], $currencyDecimals) }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td><strong>Total</strong></td>
                            @foreach ($months as $m)
                                @php
                                    $monthTotal = 0;
                                    foreach ($report as $sectionData) {
                                        $monthTotal += $sectionData['values'][$m];
                                    }
                                @endphp
                                <td class="text-end fw-bold">
                                    {{ number_format($monthTotal, $currencyDecimals) }}
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
                </div>
    </div>
</div>
    </div>
    
            <div class="mt-4">
                <a href="{{ route('pl.report.compare.view') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Comparison
                </a>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print"></i> Print Report
                </button>
            </div>
        </div>
    </div>
</div>
@endsection