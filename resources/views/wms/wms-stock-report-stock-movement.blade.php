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

                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            <h4 class="card-title">WMS Stock Movement</h4>
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                        </div>
                    </div>

                    <form class="form-sample" action="{{ url('wms-stock-movement') }}" method="get">
                        {{ csrf_field() }}
                        <div class="row">
                            <div class="col-md-4 col-sm-6 col-xs-12">
                                <select class="form-control js-example-basic-single" name="warehouse_id" id="warehouse_id">
                                    <option value="0">Select Warehouse</option>
                                    @foreach($warehouse as $warehous)
                                        <option value="{{ $warehous->id }}" {{ request('warehouse_id') == $warehous->id ? 'selected' : '' }}>
                                            {{ $warehous->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4 col-sm-6 col-xs-12">
                                <select class="form-control js-example-basic-single" name="user_id" id="user_id">
                                    <option value="0">Select User</option>
                                    @foreach($user as $usr)
                                        <option value="{{ $usr->id }}" {{ request('user_id') == $usr->id ? 'selected' : '' }}>
                                            {{ $usr->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4 col-sm-6 col-xs-12">
                                <select class="form-control js-example-basic-single" name="product_id" id="product_id">
                                    <option value="0">Select Product</option>
                                    @foreach($product as $pro)
                                        <option value="{{ $pro->id }}" {{ request('product_id') == $pro->id ? 'selected' : '' }}>
                                            {{ $pro->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
                                <input type="date" name="from_date" class="form-control"
                                    value="{{ old('from_date', request('from_date', date('Y-m-d'))) }}">
                            </div>

                            <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
                                <input type="date" name="to_date" class="form-control"
                                    value="{{ old('to_date', request('to_date', date('Y-m-d'))) }}">
                            </div>

                            <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                                <div class="submitbutton">
                                    <button type="submit" class="btn btn-primary mb-2 submit">Get</button>

                                    <button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank"
                                        onclick="exportTableToExcel('value-table', 'Stock Movement')">
                                        <i class="fa fa-file-excel-o"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    <div class="table-responsive mt-3">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Transaction No</th>
                                    <th>Date</th>
                                    <th>Unit</th>
                                    <th>In</th>
                                    <th>Out</th>
                                    <th>Base In</th>
                                    <th>Base Out</th>
                                    <th>Description</th>
                                    <th>Warehouse</th>
                                    <th>Bin</th>
                                    <th>Batch</th>
                                    <th>User</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Opening Stock</td>
                                    <td colspan="7">
                                        @foreach($openingstock as $op) 
                                            {{ $op[0] }} : {{ $op[1] }} &nbsp;&nbsp;
                                        @endforeach
                                    </td>
                                </tr>

                                @if(count($results))
                                    @foreach($results as $result)
                                        <tr id="{{ $result->id }}">
                                            <td>{{ $result->product?->name }}</td>
                                            <td>{{ $result->invoice_number }}</td>
                                            <td>{{ \Carbon\Carbon::parse($result->in_date)->format('d-m-Y') }} {{ $result->in_time }}</td>
                                            <td>{{ $result->unitRelation?->name }}</td>
                                            <td>{{ $result->in_qty }}</td>
                                            <td>{{ $result->out_qty }}</td>
                                            <td>{{ $result->converted_in_qty }}</td>
                                            <td>{{ $result->converted_out_qty }}</td>
                                            <td>{{ $result->description }}</td>
                                            <td>{{ $result->warehouse?->name }}</td>
                                            <td>{{ $result->bin?->name }}</td>
                                            <td>{{ $result->batch }}</td>
                                            <td>{{ $result->user?->name }}</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="12">Sorry, No Records found!</td>
                                    </tr>
                                @endif

                            <tr>
    <td><strong>Closing Stock</strong></td>
    <td colspan="11">
        @forelse($closingstock as $close) 
            {{ $close[0] }} : {{ number_format($close[1], 2) }} &nbsp;&nbsp;
        @empty
            No Data
        @endforelse
    </td>
</tr>


                            </tbody>
                        </table>
                    </div>

                </div> <!-- card-body -->
            </div> <!-- card -->
        </div>
    </div>
</div>



<script>
    $(document).ready(function () {
        $('#value-table').DataTable();
        $('.js-example-basic-single').select2();
    });

    function exportTableToExcel(tableID, reportName) {
        let table = document.getElementById(tableID);
        let clonedTable = table.cloneNode(true);

        let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });
        XLSX.writeFile(workbook, `${reportName}.xlsx`);
    }
</script>
@endsection
