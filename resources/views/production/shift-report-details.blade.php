@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Shift Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          
          <!-- Report Header - Visible only on screen, not on print -->
          

          <!-- Report Info - Visible only on screen, not on print -->
          <div class="row mb-4 no-print">
            <div class="col-md-6">
              <table class="table table-bordered info-table" style="width: 100%;">
                <tr>
                  <th style="width: 40%; background-color: #f5f5f5;">Date:</th>
                  <td style="width: 60%;">{{ date('d-m-Y', strtotime($date)) }}</td>
                </tr>
                <tr>
                  <th style="background-color: #f5f5f5;">Production Area:</th>
                  <td>{{ $warehouseLocation }}</td>
                </tr>
                <tr>
                  <th style="background-color: #f5f5f5;">Shift:</th>
                  <td>{{ $shift_name }}</td>
                </tr>
              </table>
            </div>
          </div>

          <!-- Work Center Sections - Each with print header -->
          @forelse($dataByWorkCenter as $workCenterName => $products)
            <div class="work-center-section" data-workcenter="{{ $workCenterName }}">
              <!-- Print Header: This will appear at the top of each work center when printed -->
              <div class="print-header" style="display: none;">
                <div style="text-align: center; margin-bottom: 20px;">
                  <h3 style="margin: 0; padding: 0;">Shift Report</h3>
                  <table style="width: 100%; margin-top: 10px; border-collapse: collapse;">
                    <tr>
                      <td style="border: 1px solid #000; padding: 5px; width: 33%;"><strong>Date:</strong> {{ date('d-m-Y', strtotime($date)) }}</td>
                      <td style="border: 1px solid #000; padding: 5px; width: 33%;"><strong>Production Area:</strong> {{ $warehouseLocation }}</td>
                      <td style="border: 1px solid #000; padding: 5px; width: 33%;"><strong>Shift:</strong> {{ $shift_name }}</td>
                    </tr>
                  </table>
                </div>
              </div>

              <!-- Work Center Title -->
              <h5 class="font-weight-bold work-center-title" style="background-color: #e9ecef; padding: 10px; border-radius: 5px; margin-top: 0;">
                WorkCenter - {{ $workCenterName }}
              </h5>
              
              @php
    $producedProducts = collect($products)->filter(fn($p) => $p->produced > 0);
@endphp

@if($producedProducts->count())
<h6 style=""><strong>Produced</strong></h6>

<div class="table-responsive mt-2">
  <table class="table table-bordered table-striped product-table">
    <thead>
      <tr>
        <th>Product</th>
        <th>Product Type</th>
        <th>Unit</th>
        <th>Produced (Qty)</th>
        <th>Produced (KG)</th>
      </tr>
    </thead>
    <tbody>
      @foreach($producedProducts as $product)
      <tr>
        <td>{{ $product->product_name }}</td>
        <td>{{ $product->product_type }}</td>
        <td>{{ $product->unit_name }}</td>
        <td class="text-right">{{ number_format($product->produced, 3) }}</td>
        <td class="text-right">{{ number_format($product->produced_kg, 2) }}</td>
      </tr>
      @endforeach
    </tbody>
    <tfoot>
      <tr>
        <td colspan="3" class="text-right"><strong>Total:</strong></td>
        <td class="text-right">{{ number_format($producedProducts->sum('produced'), 3) }}</td>
        <td class="text-right">{{ number_format($producedProducts->sum('produced_kg'), 2) }}</td>
      </tr>
    </tfoot>
  </table>
</div>
@endif

@php
    $consumedProducts = collect($products)->filter(fn($p) => $p->consumed > 0);
@endphp

@if($consumedProducts->count())
<h6 style=""><strong>Consumed</strong></h6>

<div class="table-responsive mt-2">
  <table class="table table-bordered table-striped product-table">
    <thead>
      <tr>
        <th>Product</th>
        <th>Product Type</th>
        <th>Unit</th>
        <th>Consumed (Qty)</th>
        <th>Consumed (KG)</th>
      </tr>
    </thead>
    <tbody>
      @foreach($consumedProducts as $product)
      <tr>
        <td>{{ $product->product_name }}</td>
        <td>{{ $product->product_type }}</td>
        <td>{{ $product->unit_name }}</td>
        <td class="text-right">{{ number_format($product->consumed, 3) }}</td>
        <td class="text-right">{{ number_format($product->consumed_kg, 2) }}</td>
      </tr>
      @endforeach
    </tbody>
    <tfoot>
      <tr>
        <td colspan="3" class="text-right"><strong>Total:</strong></td>
        <td class="text-right">{{ number_format($consumedProducts->sum('consumed'), 3) }}</td>
        <td class="text-right">{{ number_format($consumedProducts->sum('consumed_kg'), 2) }}</td>
      </tr>
    </tfoot>
  </table>
</div>
@endif
               
              <!-- Supervisor Signature under each work center -->
              <div class="signature-box" style="margin-top: 30px;">
               <p style="text-align: right; margin-top: 5px;">
    <strong>Supervisor:</strong> 
{{ $supervisorsByWorkCenter[trim($workCenterName)] ?? 'N/A' }}    <br><br>
    <strong>Signature:</strong> _________________________
</p>
              </div>
               <div class="signature-box" style="margin-top: 30px;">
               <p style="text-align: right; margin-top: 5px;">
    <strong>Production Manager:</strong> 
{{ $productionmanagerByWorkCenter[trim($workCenterName)] ?? 'N/A' }}    <br><br>
    <strong>Signature:</strong> _________________________
</p>
              </div>
            </div>
            
            <!-- Add break only if not last -->
            @if(!$loop->last)
              <div class="section-break"></div>
            @endif
          @empty
            <div class="row mt-4">
              <div class="col-md-12">
                <div class="alert alert-warning text-center">
                  No products found for this report.
                </div>
              </div>
            </div>
          @endforelse

          <!-- Action Buttons -->
          <div class="row mt-5 no-print">
            <div class="col-md-12 text-center">
              <button type="button" class="btn btn-success" onclick="window.print()">
                <i class="fa fa-print"></i> Print Report
              </button>
              <a href="{{ url('shift-report') }}" class="btn btn-secondary">
                <i class="fa fa-arrow-left"></i> Back
              </a>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

@endsection

@section('script')
<script>
  document.title = 'Shift Report | {{ $reference ?? '' }}';
  function exportToExcel() {
    try {
      let workbook = XLSX.utils.book_new();
      let productTables = document.querySelectorAll('.product-table');
      
      if (productTables.length === 0) {
        alert('No data to export!');
        return;
      }
      
      productTables.forEach((table, index) => {
        let workCenterHeader = table.closest('.work-center-section').querySelector('.work-center-title');
        let workCenterName = workCenterHeader ? workCenterHeader.innerText : 'WorkCenter ' + (index + 1);
        let worksheet = XLSX.utils.table_to_sheet(table, { raw: true });
        let sheetName = workCenterName.replace('WorkCenter - ', '').substring(0, 31);
        XLSX.utils.book_append_sheet(workbook, worksheet, sheetName);
      });
      
      let infoData = [
        ['Shift Report'],
        [''],
        ['Date:', '{{ date('d-m-Y', strtotime($date)) }}'],
        ['Production Area:', '{{ $warehouseLocation }}'],
        ['Shift:', '{{ $shift_name }}'],
        [''],
        ['Generated On:', '{{ date('d-m-Y h:i A') }}']
      ];
      
      let infoSheet = XLSX.utils.aoa_to_sheet(infoData);
      XLSX.utils.book_append_sheet(workbook, infoSheet, 'Report Info');
      
      let filename = `Shift_Report_{{ $reference ?? 'report' }}_{{ date('d-m-Y', strtotime($date ?? 'now')) }}.xlsx`;
      XLSX.writeFile(workbook, filename);
      
    } catch (error) {
      console.error('Export error:', error);
      alert('Error exporting to Excel: ' + error.message);
    }
  }
</script>

<style>
  /* ========== SCREEN STYLES ========== */
  
  .table-bordered,
  .table-bordered th,
  .table-bordered td,
  .product-table,
  .product-table th,
  .product-table td {
    border: 1px solid #dee2e6 !important;
    border-collapse: collapse !important;
  }
  
  .product-table thead th,
  .table-bordered thead th {
    background-color: #f5f5f5 !important;
    font-weight: 600 !important;
    border-bottom-width: 2px !important;
    border-bottom-color: #dee2e6 !important;
    padding: 12px 8px !important;
  }
  
  .product-table tbody td,
  .table-bordered tbody td {
    padding: 8px !important;
    vertical-align: middle !important;
  }
  
  .product-table tfoot td,
  .table-bordered tfoot td {
    background-color: #f8f9fa !important;
    font-weight: bold !important;
    padding: 8px !important;
  }
  
  .info-table th {
    background-color: #f5f5f5;
    width: 40%;
    border: 1px solid #dee2e6 !important;
    padding: 8px !important;
  }
  
  .info-table td {
    width: 60%;
    border: 1px solid #dee2e6 !important;
    padding: 8px !important;
  }
   
  .text-right {
    text-align: right !important;
  }
  
  .signature-box {
    margin-top: 30px;
  }
  
  .signature-box p {
    text-align: right;
    margin-top: 5px;
    margin-bottom: 0;
  }
  
  .card {
    border: 1px solid #dee2e6;
    border-radius: 4px;
  }
  
  .card-body {
    padding: 20px;
  }
  
  .table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }
  
  /* ========== IMPROVED PRINT STYLES ========== */
  
  @media print {
    /* Hide UI elements */
    .no-print,
    .btn,
    button,
    a.btn,
    .navbar,
    .sidebar,
    .main-header,
    .main-sidebar,
    .main-footer,
    .top-nav,
    .side-menu,
    header,
    nav,
    .menu,
    .logo,
    .breadcrumb,
    .page-header {
      display: none !important;
    }
    
    /* Ensure main content visibility */
    .main-panel,
    .content-wrapper,
    .card,
    .card-body {
      display: block !important;
      margin: 0 !important;
      padding: 0 !important;
      background: white !important;
    }
    
    .card {
      border: none !important;
      box-shadow: none !important;
    }
    
    /* Page margins */
    @page {
      margin: 1.5cm;
      size: portrait;
    }
    
    body {
      margin: 0;
      padding: 0;
      background: white;
    }
    
    /* Show print header */
    .print-header {
      display: block !important;
      margin-bottom: 20px !important;
    }
    
    /* Force borders */
    .table-bordered,
    .table-bordered th,
    .table-bordered td,
    .info-table,
    .info-table th,
    .info-table td,
    .product-table,
    .product-table th,
    .product-table td {
      border: 1px solid #000 !important;
      border-collapse: collapse !important;
    }
    
    .table {
      width: 100% !important;
      margin-bottom: 1rem !important;
    }
    
    th, td {
      padding: 8px !important;
      text-align: left !important;
    }
    
    .text-right {
      text-align: right !important;
    }
    
    /* Work center section - start each on new page */
  .work-center-section {
  page-break-before: always;
}

/* 🚀 IMPORTANT FIX */
.work-center-section:first-child {
  page-break-before: auto;
}
    
.product-table {
  page-break-inside: auto;
}
    /* Remove page break after last section */
    .work-center-section:last-child {
      page-break-after: auto;
      break-after: auto;
    }
    
    /* Prevent page breaks inside work center elements */
    .work-center-title,
    .table-responsive,
    .signature-box {
      page-break-inside: avoid;
      break-inside: avoid;
    }
    
    /* Keep table header and footer */
   thead {
  display: table-header-group;
}

tfoot {
  display: table-footer-group;
}
    
    /* Prevent orphan rows */
    tr {
      page-break-inside: avoid;
      break-inside: avoid;
    }
    
    /* Better table breaking */
    table {
      page-break-inside: auto;
    }
    
    /* Ensure signature doesn't get orphaned */
    .signature-box {
      margin-top: 30px !important;
      page-break-inside: avoid;
      break-inside: avoid;
      page-break-before: avoid;
    }
    
    /* Work center header styling */
    .work-center-title {
      margin-top: 0 !important;
      margin-bottom: 10px !important;
      background-color: #e9ecef !important;
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
      page-break-after: avoid !important;
    }
    .work-center-title {
  page-break-after: avoid;
}
    
    /* Background colors */
    .product-table thead th,
    .table-bordered thead th,
    .info-table th {
      background-color: #f0f0f0 !important;
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }
    
    .product-table tfoot td {
      background-color: #f8f9fa !important;
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }
    
    /* Fix word wrapping */
    .product-table td {
      word-wrap: break-word !important;
      word-break: break-word !important;
      white-space: normal !important;
    }
    
    /* Remove any extra breaks */
    .section-break {
      display: none !important;
    }
    
    .table-responsive {
      overflow: visible !important;
    }
    
    /* Prevent blank pages by ensuring content fills page */
    .work-center-section {
      min-height: 100%;
    }
    
    /* Force content to stay together when possible */
    .work-center-section > * {
      page-break-inside: avoid;
    }
    
    /* Allow break only after the entire section content */
    .work-center-section {
      break-inside: avoid-page;
    }
    
    /* Signature on same page as last row when possible */
    .signature-box {
      position: relative;
      margin-top: auto;
    }
  }
  
  /* Additional fix for Firefox */
  @-moz-document url-prefix() {
    @media print {
      .work-center-section {
        page-break-after: always;
      }
      .signature-box {
  page-break-inside: avoid;
  page-break-before: avoid;
}
    }
  }
</style>
@endsection