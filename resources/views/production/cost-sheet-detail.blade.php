@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Cost Sheet</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          
          <!-- Header -->
          <div class="d-flex justify-content-between align-items-center mb-3">
            
            <div>
              <a href="{{ url('cost-sheet-report?' . http_build_query(request()->except(['production_no', 'product_filter']))) }}" 
                 class="btn btn-sm btn-secondary">
                <i class="fa fa-arrow-left"></i> Back to Report
              </a>
               <a href="{{ route('cost.sheet.export', $production->invoice_no) }}" 
                 class="btn btn-sm btn-success">
                <i class="fa fa-file-excel-o"></i> Export Excel
              </a>
              <button onclick="window.print()" class="btn btn-sm btn-success">
                <i class="fa fa-print"></i> Print
              </button>
            </div>
          </div>

          <!-- Main Product Info -->
          <div class="row mb-4">
            <div class="col-md-3">
              <strong>Reference:</strong> {{ $production->invoice_no }}
            </div>
            <div class="col-md-3">
              <strong>Product:</strong> {{ $production->product->name ?? 'N/A' }}
            </div>
            <div class="col-md-3">
              <strong>Quantity:</strong> {{ number_format($production->quantity, 3) }} {{ $production->unitData->name ?? '' }}
            </div>
            <div class="col-md-3">
              <strong>Total Cost:</strong> {{ number_format($production->production_cost ?? 0, 2) }}
            </div>
          </div>

          <!-- Cost Breakdown - Sections -->
          @foreach($sections as $section)
          <div class="table-responsive" style="margin-top: 20px;">
            <table class="table table-bordered table-sm" style="width:100%;">
              <thead>
                <tr style="background-color: #2c3e50; color: white;">
                  <th colspan="7" style="font-size:14px;">
                    {{ $section['type'] }}: {{ $section['invoice_no'] }} - {{ $section['product_name'] }}
                  </th>
                </tr>
                <tr class="thead-dark">
                  <th style="width:35%;">Component</th>
                  <th style="width:8%;">Unit</th>
                  <th style="width:10%;" class="text-right">Quantity</th>
                  <th style="width:12%;" class="text-right">Unit Cost</th>
                  <th style="width:12%;" class="text-right">Cost</th>
                  <th style="width:10%;">Source</th>
                  <th style="width:13%;">Source Reference</th>
                </tr>
              </thead>
              <tbody>
                @foreach($section['children'] as $child)
                  <tr>
                    <td>{{ $child['product_name'] }}</td>
                    <td>{{ $child['unit'] }}</td>
                    <td class="text-right">{{ number_format($child['quantity'], 3) }}</td>
                    <td class="text-right">{{ number_format($child['unit_cost'], 4) }}</td>
                    <td class="text-right">{{ number_format($child['total_cost'], 2) }}</td>
                    <td>{{ $child['source'] }}</td>
                    <td>
                      @if($child['source_reference'])
                        {{ $child['source_reference'] }}
                      @else
                        -
                      @endif
                    </td>
                  </tr>
                @endforeach
                
                <!-- Total Row -->
                <tr class="table-active font-weight-bold">
                  <td><strong>Total Cost</strong></td>
                  <td>-</td>
                  <td class="text-right">{{ number_format($section['total_qty'], 3) }}</td>
                  <td class="text-right">{{ number_format($section['per_unit_cost'], 4) }}</td>
                  <td class="text-right"><strong>{{ number_format($section['total_cost'], 2) }}</strong></td>
                  <td colspan="2"></td>
                </tr>
              </tbody>
            </table>
          </div>
          @endforeach

        </div>
      </div>
    </div>
  </div>
</div>

@endsection

@section('script')
<style>
@media print {
    .btn, .no-print { display: none !important; }
    .card { border: none !important; box-shadow: none !important; }
    .table { font-size: 10px !important; }
    .table td, .table th { padding: 3px 6px !important; }
    .table-responsive { overflow: visible !important; }
}
</style>
@endsection