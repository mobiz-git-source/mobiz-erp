@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Stock Value Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    <!-- Page Title -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            
                        </div>
                        <div class="col-md-6 text-right">
                             <button type="button" class="btn btn-success" id="myexel" onclick="exportTableToExcel('value-table', 'Stock Value Report')">
                                <i class="fa fa-file-excel-o"></i> Export
                             </button>
                        </div>
                    </div>

                    <!-- Filters Form -->
                    <form method="GET" action="{{ url('stock-value-report') }}">
                        <div class="form-row row">
                            <div class="form-group col-md-3">
                                <label for="product_id">Product</label>
                                <select name="product_id" class="form-control" id="product-select" onchange="this.form.submit()">
                                   <option value="">-- Select Product --</option>
                                    @foreach($products as $pro)
                                        <option value="{{ $pro->id }}" {{ $productId == $pro->id ? 'selected' : '' }}>{{ $pro->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- <div class="form-group col-md-3">
                                <label for="category_id">Category</label>
                                <select name="category_id" class="form-control" onchange="this.form.submit()">
                                    <option value="">All Categories</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group col-md-3">
                                <label for="sub_category_id">Subcategory</label>
                                <select name="sub_category_id" class="form-control" onchange="this.form.submit()">
                                    <option value="">All Subcategories</option>
                                    @foreach($subCategories as $sub)
                                        <option value="{{ $sub->id }}" {{ $subCategoryId == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                                    @endforeach
                                </select>
                            </div> -->

                            <div class="form-group col-md-3">
                                <label for="warehouse_id">Warehouse</label>
                                <select name="warehouse_id" class="form-control" onchange="this.form.submit()">
                                    <option value="">All Warehouses</option>
                                    @foreach($warehouses as $wh)
                                        <option value="{{ $wh->id }}" {{ $warehouseId == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </form>

                    <!-- Table Section -->
                    <div class="table-responsive">
                        <table id="value-table" class="table table-bordered table-striped table-hover">
                            <thead class="thead-dark text-center">
                                <tr>
                                    <th>#</th>
                                    <th>Warehouse</th>
                                    <th>Item</th>
                                    <th>Unit</th>
                                    <th>Qty</th>
                                    <th>Rate</th>
                                    <th>Stock Value</th>
                                </tr>
                            </thead>  
                            <tbody>
                                @forelse($results as $index => $row)
                                    <tr>
                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td>{{ $row->Warehouse }}</td>
                                        <td>{{ $row->Item }}</td>
                                        <td>{{ $row->Unit_1 ?? '-' }}</td>
                                        <td class="text-end">{{ number_format($row->Qty_1, 3) }}</td>
                                        <td class="text-end">{{ number_format($row->rate, 2) }}</td>
                                        <td class="text-end">{{ number_format($row->Stock_Value, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-danger">
                                            No stock records found.
                                        </td>
                                    </tr>
                                @endforelse

                                @if(count($results) > 0)
                                <tr class="table-success fw-bold">
                                    <td colspan="6" class="text-end">Grand Total</td>
                                    <td class="text-end">
                                        {{ number_format(collect($results)->sum('Stock_Value'), 2) }}
                                    </td>
                                </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                </div> <!-- .card-body -->
            </div> <!-- .card -->
        </div> <!-- .grid-margin -->
    </div> <!-- .content-wrapper -->
</div> <!-- .main-panel -->

@endsection

@section('script')
<script>
    $(document).ready(function() {
        $('#product-select').select2({
            placeholder: 'Select a product',
            allowClear: true,
            width: '100%'
        });
    });

    function exportTableToExcel(tableID, reportName) {
        let table = document.getElementById(tableID);
        let clonedTable = table.cloneNode(true);

        for (let header of clonedTable.rows[0].cells) {
            header.style.fontWeight = 'bold';
        }

        let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });
        XLSX.writeFile(workbook, `${reportName}.xlsx`);
    }
</script>
@endsection
