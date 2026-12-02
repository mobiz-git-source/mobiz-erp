@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    
                    <!-- Page Title -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h4 class="card-title">Stock Report</h4>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="button" class="btn btn-success" id="myexel" onclick="exportTableToExcel('value-table', 'Stock Report')">
                                <i class="fa fa-file-excel-o"></i> Export
                            </button>
                        </div>
                    </div>

                    <!-- Filters Form -->
                    <form method="GET" action="{{ url('wms-stock-report') }}">
                        <div class="form-row row">
                            <div class="form-group col-md-3">
                                <label for="filter_stock">Filter Stock Type</label>
                                <select name="filter_stock" id="filter_stock" class="form-control" onchange="this.form.submit()">
                                    <option value="warehouse_stock" {{ $filterStock == 'warehouse_stock' ? 'selected' : '' }}>Warehouse Stock</option>
                                    <!-- <option value="location_wise" {{ $filterStock == 'location_wise' ? 'selected' : '' }}>Location Wise</option> -->
                                </select>
                            </div>

                            <div class="form-group col-md-3">
                                <label for="product_id">Product</label>
                                <select name="product_id" class="form-control" id="product-select" onchange="this.form.submit()">
                                    <option value="">-- Select Product --</option>
                                    @foreach($products as $pro)
                                        <option value="{{ $pro->id }}" {{ $productId == $pro->id ? 'selected' : '' }}>{{ $pro->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group col-md-3">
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
                            </div>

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

                    <!-- Flash Message -->
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">{{ $message }}</div>
                    @endif

                    <!-- Table Section -->
                    <div class="table-responsive">
                        <table id="value-table" class="table table-bordered table-striped table-hover">
                            <thead class="thead-dark text-center">
                                <tr>
                                    <th>#</th>
                                    <th>Warehouse</th>
                                    <th>Bin</th>
                                    <th>Item</th>
                                    <th>Category</th>
                                    <th>Sub Category</th>
                                    <th>Batch</th>
                                    <th>Expiry</th>
                                    <th>Unit</th>
                                    <th>In Qty</th>
                                    <th>Out Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($results as $index => $row)
                                    <tr>
                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td>{{ $row->warehouse->name ?? '-' }}</td>
                                        <td>{{ $row->bin->name ?? '-' }}</td>
                                        <td>{{ $row->product->name ?? '-' }}</td>
                                        <td>{{ $row->category->name ?? '-' }}</td>
                                        <td>{{ $row->subCategory->name ?? '-' }}</td>
                                        <td>{{ $row->batch ?? '-' }}</td>
                                        <td>{{ $row->expiry ? \Carbon\Carbon::parse($row->expiry)->format('d-m-Y') : '-' }}</td>
                                        <td>{{ $row->unitRelation->name ?? '-' }}</td>
                                        <td class="text-end">{{ number_format($row->in_qty, 3) }}</td>
                                        <td class="text-end">{{ number_format($row->out_qty, 3) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="13" class="text-center text-danger">No stock records found.</td>
                                    </tr>
                                @endforelse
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
