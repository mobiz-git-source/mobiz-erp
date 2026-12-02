@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Region Wise Sales Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    

                    <form class="form-sample" action="{{ url('emirates-wise-sales') }}" method="get">
                        {{ csrf_field() }}
                        <div class="row mz-filters">
                            <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
                                <label>From Date</label>
<input type="date" name="from_date" class="form-control" value="{{ $from_date }}">
                            </div>
                            <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
                                <label>To Date</label>
<input type="date" name="to_date" class="form-control" value="{{ $to_date }}">
                            </div>
                            <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                                <div class="submitbutton">
                                    <button type="submit" class="btn btn-primary mb-2 submit">Get</button>
                                    <button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank" onclick="exportTableToExcel('value-table', 'Emirates Wise Sales')">
                                        <i class="fa fa-file-excel-o"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>

                    <p class="text-center">{{ date('M y', strtotime($from_date)) }} - {{ date('M y', strtotime($to_date)) }} SALES</p>

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>EMIRATES</th>
                                    <th class="text-right">Total</th>
                                    <th class="text-right">VAT</th>
                                    <th class="text-right">Grand Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($monthlySales as $month => $sales)
                                    <tr style="background-color:rgb(89, 97, 89); color: white;">
                                        <th colspan="4" class="fw-bold text-center">{{ $month }}</th>
                                    </tr>

                                    @foreach($provinces as $province)
                                        <tr>
                                            <td>{{ $province }}</td>
                                            <td class="text-right">{{ number_format($sales[$province]['total'] ?? 0,$currencyDecimals ?? 2) }}</td>
                                            <td class="text-right">{{ number_format($sales[$province]['vat'] ?? 0,$currencyDecimals ?? 2) }}</td>
                                            <td class="text-right">{{ number_format($sales[$province]['grand_total'] ?? 0,$currencyDecimals ?? 2) }}</td>
                                        </tr>
                                    @endforeach

                                    <!-- Monthly Total Row -->
                                    <tr style="color: rgb(39, 83, 39); font-weight: bold;">
                                        <td>TOTAL</td>
                                        <td class="text-right">{{ number_format(array_sum(array_column($sales, 'total')),$currencyDecimals ?? 2) }}</td>
                                        <td class="text-right">{{ number_format(array_sum(array_column($sales, 'vat')),$currencyDecimals ?? 2) }}</td>
                                        <td class="text-right">{{ number_format(array_sum(array_column($sales, 'grand_total')),$currencyDecimals ?? 2) }}</td>
                                    </tr>
                                @endforeach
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
<script>
    function exportTableToExcel(tableID, reportName) {
        let table = document.getElementById(tableID);
        let clonedTable = table.cloneNode(true);

        let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });
        XLSX.writeFile(workbook, `${reportName}.xlsx`);
    }
</script>
@endsection
