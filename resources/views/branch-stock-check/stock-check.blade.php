@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Branch stock check</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            
                        </div>
                        <div class="col-md-6 text-right">
                            @if($generateClicked && count($results) > 0)
                                <button type="button" class="btn btn-success" id="myexel" onclick="exportTableToExcel('stock-table', 'Stock Check Report')">
                                    <i class="fa fa-file-excel-o"></i> Export
                                </button>
                            @endif
                        </div>
                    </div>

                    <form method="GET">
                        <div class="row mz-filters">
                            <div class="col-md-2">
                                <label>Filter Type</label>
                                <select name="filter_type" class="form-control">
                                    <option value="summary" {{ request('filter_type', 'summary') == 'summary' ? 'selected' : '' }}>Summary</option>
                                    <option value="detail" {{ request('filter_type') == 'detail' ? 'selected' : '' }}>Detail</option>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label>Branch</label>
                                <select name="branch_id" class="form-control">
                                    <option value="all">All Branches</option>
                                    @foreach($branches as $branch)
                                        <option value="{{ $branch->id }}"
                                            {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                            {{ $branch->branch_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label>Warehouse</label>
                                <select name="warehouse_id" class="form-control">
                                    <option value="">All Warehouses</option>
                                    @foreach($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}"
                                            {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label>Product</label>
                                <select name="product_id" class="form-control">
                                    <option value="">All Products</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}"
                                            {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                            {{ $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3 mt-4">
                                <button class="btn btn-primary" name="generate" value="1">
                                    Generate
                                </button>
                                <a href="{{ route('stock.check') }}" class="btn btn-secondary">
                                    Clear
                                </a>
                            </div>
                        </div>
                    </form>

                    <hr>

                    @if($generateClicked)
                        <div class="mt-4">
                            <h5 class="mb-3">
                                @if(count($results) > 0)
                                    Showing {{ count($results) }} record(s) - {{ ucfirst($filterType) }} View
                                @else
                                    No records found
                                @endif
                            </h5>
                            
                            @if(count($results) > 0)
                                <div class="table-responsive">
                                    <table id="stock-table" class="table table-bordered table-striped">
                                        <thead class="thead-dark text-center">
                                            <tr>
                                                <th>#</th>
                                                <th>Branch</th>
                                                <th>Warehouse</th>
                                                <th>Item</th>
                                                <th>Product Type</th>
                                                @if($filterType == 'detail')
                                                    <th>Batch</th>
                                                    <th>Expiry</th>
                                                @endif
                                                <th>Unit 1</th>
                                                <th style="text-align:right">Qty 1</th>
                                                <th>Unit 2</th>
                                                <th style="text-align:right">Qty 2</th>
                                                <th>Unit 3</th>
                                                <th style="text-align:right">Qty 3</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php
                                                $totalQty1 = 0;
                                                $totalQty2 = 0;
                                                $totalQty3 = 0;
                                            @endphp
                                            @foreach($results as $index => $row)
                                            @php
                                                $totalQty1 += $row->Qty_1 ?? 0;
                                                $totalQty2 += $row->Qty_2 ?? 0;
                                                $totalQty3 += $row->Qty_3 ?? 0;
                                            @endphp
                                            <tr>
                                                <td class="text-center">{{ $index + 1 }}</td>
                                                <td>{{ $row->Branch }}</td>
                                                <td>{{ $row->Warehouse }}</td>
                                                <td>{{ $row->Item }}</td>
                                                <td>{{ $row->Product_Type ?? '-' }}</td>
                                                @if($filterType == 'detail')
                                                    <td>{{ $row->batch_code ?? '-' }}</td>
                                                    <td>{{ $row->expiry ?? '-' }}</td>
                                                @endif
                                                <td>{{ $row->Unit_1 ?? '-' }}</td>
                                                <td class="text-end" style="text-align:right">{{ number_format($row->Qty_1, 3) }}</td>
                                                <td>{{ $row->Unit_2 ?? '-' }}</td>
                                                <td class="text-end" style="text-align:right">{{ $row->Qty_2 !== null ? number_format($row->Qty_2, 3) : '-' }}</td>
                                                <td>{{ $row->Unit_3 ?? '-' }}</td>
                                                <td class="text-end" style="text-align:right">{{ $row->Qty_3 !== null ? number_format($row->Qty_3, 3) : '-' }}</td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr class="font-weight-bold bg-light">
                                                <td colspan="{{ $filterType == 'detail' ? 7 : 5 }}" class="text-right">Total</td>
                                                <td></td>
                                                <td class="text-end" style="text-align:right">{{ number_format($totalQty1, 3) }}</td>
                                                <td></td>
                                                <td class="text-end" style="text-align:right">{{ number_format($totalQty2, 3) }}</td>
                                                <td></td>
                                                <td class="text-end" style="text-align:right">{{ number_format($totalQty3, 3) }}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            @else
                                <div class="alert alert-info">
                                    <i class="fa fa-info-circle"></i> No stock records found for the selected filters.
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    function exportTableToExcel(tableID, reportName) {
        let table = document.getElementById(tableID);
        let clonedTable = table.cloneNode(true);
        
        for (let header of clonedTable.rows[0].cells) {
            header.style.fontWeight = 'bold';
        }
        
        for (let row of clonedTable.rows) {
            for (let cell of row.cells) {
                if (cell.innerText.toLowerCase().includes('total')) {
                    cell.style.textAlign = 'right';
                    cell.style.fontWeight = 'bold';
                }
            }
        }
        
        let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });
        XLSX.writeFile(workbook, `${reportName}.xlsx`);
    }
</script>
@endsection