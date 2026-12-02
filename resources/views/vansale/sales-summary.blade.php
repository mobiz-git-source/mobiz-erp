@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Summary</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                        </div>
                        @if(isset($filter_type) && ($filter_type == 'customer-wise' || $filter_type == 'product-wise'))
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12 text-right">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-primary toggle-view" data-view="report">
                                    <i class="mdi mdi-chart-bar"></i> Report
                                </button>
                                <button type="button" class="btn btn-secondary toggle-view" data-view="graph">
                                    <i class="mdi mdi-chart-line"></i> Graph
                                </button>
                            </div>
                        </div>
                        @endif
                    </div>
                    
                    <form class="form-sample" action="{{ url('sales-summary') }}" method="get">
                        {{ csrf_field() }}
                        <div class="row">
                            <div class="col-md-5 col-sm-6 col-xs-12">
                                <select class="form-control select2" name="product_id" id="product_id">
                                    <option value="0">Select Product</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                            {{ $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                                <select class="form-control" name="product_type" id="product_type">
                                    <option value="0">Select Type</option>
                                    @foreach($productTypes as $producttype)
                                        <option value="{{ $producttype->id }}" {{ request('product_type') == $producttype->id ? 'selected' : '' }}>
                                            {{ $producttype->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3 col-sm-6 col-xs-12 mt-2">
                                <select class="form-control" name="user_id" id="user_id">
                                    <option value="0">Select Sales Executive</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                            {{ $user->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-md-3 col-sm-6 col-xs-12 mt-2">
                                <select class="form-control select2" name="customer_id" id="customer_id">
                                    <option value="0">Select Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                                <input type="date" name="from_date" class="form-control" value="{{ request('from_date', \Carbon\Carbon::now()->format('Y-m-d')) }}" id="from_date">
                            </div>

                            <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                                <input type="date" name="to_date" class="form-control" value="{{ request('to_date', \Carbon\Carbon::now()->format('Y-m-d')) }}" id="to_date">
                            </div>

                            <div class="col-md-3 col-sm-6 col-xs-12 mt-2">
                                <select class="form-control select2" name="category_id" id="category_id">
                                    <option value="0">Select Category</option>
                                    @foreach($category as $cate)
                                        <option value="{{ $cate->id }}" {{ request('category_id') == $cate->id ? 'selected' : '' }}>
                                            {{ $cate->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3 col-sm-6 col-xs-12 mt-2">
                                <select class="form-control select2" name="subcategory_id" id="subcategory_id">
                                    <option value="0">Select Sub Category</option>
                                    @foreach($subCategory as $subcate)
                                        <option value="{{ $subcate->id }}" {{ request('subcategory_id') == $subcate->id ? 'selected' : '' }}>
                                            {{ $subcate->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3 col-sm-6 col-xs-12 mt-2">
                                <select class="form-control" name="filter_type" id="filter_type">
                                    <option value="product-wise" {{ request('filter_type') == 'product-wise' ? 'selected' : '' }}>Product Wise</option>
                                    <option value="product-wise-detail" {{ request('filter_type') == 'product-wise-detail' ? 'selected' : '' }}>Product Wise Detail</option>
                                    <option value="customer-wise" {{ request('filter_type') == 'customer-wise' ? 'selected' : '' }}>Customer Wise</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3 col-sm-6 col-xs-12 mt-2">
                                <select class="form-control" name="split_type" id="split_type">
                                    <option value="monthly" {{ request('split_type') == 'monthly' ? 'selected' : '' }}>Monthly</option>
                                    <option value="quarterly" {{ request('split_type') == 'quarterly' ? 'selected' : '' }}>Quarterly</option>
                                    <option value="half-yearly" {{ request('split_type') == 'half-yearly' ? 'selected' : '' }}>Half Yearly</option>
                                    <option value="yearly" {{ request('split_type') == 'yearly' ? 'selected' : '' }}>Yearly</option>
                                </select>
                            </div>

                            <div class="col-md-3 col-sm-6 col-xs-12 mt-2">
                                <select class="form-control select2" name="group_id" id="group_id">
                                    <option value="0">Select Group</option>
                                    @foreach($customerGroups as $groups)
                                        <option value="{{ $groups->id }}" {{ request('group_id') == $groups->id ? 'selected' : '' }}>
                                            {{ $groups->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                                <div class="submitbutton">
                                    <button type="submit" class="btn btn-primary mb-2 submit">Get</button>
                                    <button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank"
                                        onclick="exportTableToExcel('value-table', 'Sales Summary')">
                                        <i class="fa fa-file-excel-o"></i> Export
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form> 
                    
                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{$message}}</p>
                    </div>
                    @endif

                    <!-- Report View -->
                    <div id="report-view" class="view-section" style="display: {{ (isset($filter_type) && ($filter_type == 'customer-wise' || $filter_type == 'product-wise')) ? 'block' : 'block' }};">
                        <div class="table-responsive">
                            <table class="table table-hover" id="value-table">
                                <thead>
                                    <tr>
                                        <th>SLNO</th>
                                        @if(isset($filter_type) && $filter_type == 'customer-wise')
                                            <th>Customer</th>
                                            <th>Sales Executive</th>
                                            @if(isset($periods) && count($periods))
                                                @foreach($periods as $period)
                                                    <th class="text-right">{{ $period }}</th>
                                                @endforeach
                                            @endif
                                            <th class="text-right">Total Taxable</th>
                                            <th class="text-right">Total Tax</th>
                                            <th class="text-right">Total Amount</th>
                                        @elseif(isset($filter_type) && $filter_type == 'product-wise' && isset($periods))
                                            <th>Product</th>
                                            <th>Type</th>
                                            <th>Unit</th>
                                            <th class="text-right">Qty</th>
<th class="text-right">Rate</th>

@foreach($periods as $period)
    <th class="text-right">{{ $period }} - Amount</th>
@endforeach

<th class="text-right">Vat</th>
<th class="text-right">Total</th>
                                        @elseif(isset($filter_type) && $filter_type == 'product-wise-detail')
                                            <th>Invoice Date</th>
                                            <th>Invoice No</th>
                                            <th>Customer</th>
                                            <th>Product</th>
                                            <th>Type</th>
                                            <th>Unit</th>
                                            <th class="text-right">Qty</th>
                                            <th class="text-right">Rate</th>
                                            <th class="text-right">Amount</th>
                                            <th class="text-right">Vat</th>
                                            <th class="text-right">Total</th>
                                            <th>Sales Executive</th>
                                        @else
                                            <th>Product</th>
                                            <th>Type</th>
                                            <th>Unit</th>
                                            <th class="text-right">Qty</th>
                                            <th class="text-right">Rate</th>
                                            <th class="text-right">Amount</th>
                                            <th class="text-right">Vat</th>
                                            <th class="text-right">Total</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(isset($filter_type) && $filter_type == 'customer-wise')
                                        @if(isset($results) && count($results))
                                            @php $counter = 1; @endphp
                                            @foreach($results as $customer)
                                                <tr>
                                                    <td>{{ $counter++ }}</td>
                                                    <td>{{ $customer['customer'] }}</td>
                                                    <td>{{ $customer['salesman'] }}</td>
                                                    @if(isset($periods) && count($periods))
                                                        @foreach($periods as $period)
                                                            <td class="text-right">
                                                                {{ number_format($customer['periods'][$period]['taxable'] ?? 0, $currencyDecimals ??  2) }}
                                                            </td>
                                                        @endforeach
                                                    @endif
                                                    <td class="text-right font-weight-bold">
                                                        {{ number_format($customer['totals']['taxable'], $currencyDecimals ??  2) }}
                                                    </td>
                                                    <td class="text-right font-weight-bold">
                                                        {{ number_format($customer['totals']['tax_amt'], $currencyDecimals ?? 2) }}
                                                    </td>
                                                    <td class="text-right font-weight-bold">
                                                        {{ number_format($customer['totals']['amount'], $currencyDecimals ?? 2) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                            
                                         
                                            @php
                                                $grandTotals = [];
                                                if(isset($periods) && count($periods)) {
                                                    foreach($periods as $period) {
                                                        $grandTotals[$period] = 0;
                                                        foreach($results as $customer) {
                                                            $grandTotals[$period] += $customer['periods'][$period]['taxable'] ?? 0;
                                                        }
                                                    }
                                                }
                                                
                                                $totalTaxable = 0;
                                                $totalTaxAmt = 0;
                                                $totalAmount = 0;
                                                foreach($results as $customer) {
                                                    $totalTaxable += $customer['totals']['taxable'];
                                                    $totalTaxAmt += $customer['totals']['tax_amt'];
                                                    $totalAmount += $customer['totals']['amount'];
                                                }
                                            @endphp
                                            <tr style="font-weight: bold; background-color: #f8f9fa;">
                                                <td colspan="3" class="text-right">Grand Total:</td>
                                                @if(isset($periods) && count($periods))
                                                    @foreach($periods as $period)
                                                        <td class="text-right">
                                                            {{ number_format($grandTotals[$period],  $currencyDecimals ??2) }}
                                                        </td>
                                                    @endforeach
                                                @endif
                                                <td class="text-right">{{ number_format($totalTaxable, $currencyDecimals ?? 2) }}</td>
                                                <td class="text-right">{{ number_format($totalTaxAmt, $currencyDecimals ?? 2) }}</td>
                                                <td class="text-right">{{ number_format($totalAmount, $currencyDecimals ?? 2) }}</td>
                                            </tr>
                                        @else
                                            <tr>
                                                <td colspan="{{ isset($periods) ? count($periods) + 4 : 10 }}" class="text-center">
                                                    Sorry, No Records found!
                                                </td>
                                            </tr>
                                        @endif
                                        
                                   @elseif(isset($filter_type) && $filter_type == 'product-wise' && isset($periods))
    @if(isset($results) && count($results))
        @php $counter = 1; @endphp
        @foreach($results as $product)
            <tr>
                <td>{{ $counter++ }}</td>
                <td>
                    {{ $product['product_name'] ?? 'N/A' }}
                    @if(isset($product['has_packing_unit']) && $product['has_packing_unit'])
                     
                    @endif
                </td>
                <td>{{ $product['product_type'] ?? 'N/A' }}</td>
                <td>
                    @if(isset($product['has_packing_unit']) && $product['has_packing_unit'])
                        {{ $product['packing_unit_name'] ?? 'N/A' }}
                      
                    @else
                        {{ $product['unit'] ?? 'N/A' }}
                    @endif
                </td>
                <td class="text-right font-weight-bold">
                    {{ number_format($product['totals']['quantity'], 3) }}
                    @if(isset($product['has_packing_unit']) && $product['has_packing_unit'])
                      
                    @endif
                </td>
                <td class="text-right">
                    @php
                        $avgRate = 0;
                        $rateCount = 0;
                        foreach($periods as $period){
                            $avgRate += $product['periods'][$period]['mrp'] ?? 0;
                            if(($product['periods'][$period]['mrp'] ?? 0) > 0){
                                $rateCount++;
                            }
                        }
                        $avgRate = $rateCount > 0 ? $avgRate / $rateCount : 0;
                    @endphp
                    {{ number_format($avgRate, $currencyDecimals ?? 2) }}
                </td>
                @foreach($periods as $period)
                    @php
                        $periodData = $product['periods'][$period] ?? [];
                    @endphp
                    <td class="text-right">
                        {{ number_format($periodData['taxable'] ?? 0, $currencyDecimals ?? 2) }}
                       
                    </td>
                @endforeach
                <td class="text-right font-weight-bold">
                    {{ number_format($product['totals']['tax_amt'],  $currencyDecimals ??2) }}
                </td>
                <td class="text-right font-weight-bold">
                    {{ number_format($product['totals']['amount'], $currencyDecimals ?? 2) }}
                </td>
            </tr>
        @endforeach
        
        @php
            $grandTotals = [];
            $totalQuantity = 0;
            $totalOriginalQuantity = 0;
            $totalTaxable = 0;
            $totalTaxAmt = 0;
            $totalAmount = 0;
            
            if(isset($periods) && count($periods)) {
                foreach($periods as $period) {
                    $grandTotals[$period] = [
                        'quantity' => 0,
                        'original_quantity' => 0,
                        'mrp' => 0,
                        'taxable' => 0,
                        'tax_amt' => 0,
                        'amount' => 0,
                        'count' => 0
                    ];
                    foreach($results as $product) {
                        $periodData = $product['periods'][$period] ?? null;
                        if($periodData) {
                            $qty = $periodData['quantity'] ?? 0;
                            $grandTotals[$period]['quantity'] += $qty;
                            $grandTotals[$period]['original_quantity'] += $periodData['original_quantity'] ?? ($qty * ($product['conversion_rate'] ?? 1));
                            $grandTotals[$period]['taxable'] += $periodData['taxable'];
                            $grandTotals[$period]['tax_amt'] += $periodData['tax_amt'];
                            $grandTotals[$period]['amount'] += $periodData['amount'];
                            $grandTotals[$period]['mrp'] += $periodData['mrp'];
                            $grandTotals[$period]['count']++;
                        }
                    }
                    if($grandTotals[$period]['count'] > 0) {
                        $grandTotals[$period]['mrp'] = $grandTotals[$period]['mrp'] / $grandTotals[$period]['count'];
                    }
                    
                    $totalQuantity += $grandTotals[$period]['quantity'];
                    $totalOriginalQuantity += $grandTotals[$period]['original_quantity'];
                    $totalTaxable += $grandTotals[$period]['taxable'];
                    $totalTaxAmt += $grandTotals[$period]['tax_amt'];
                    $totalAmount += $grandTotals[$period]['amount'];
                    
                }
            }
        @endphp
        <tr style="font-weight: bold; background-color: #f8f9fa;">
            <td colspan="4" class="text-right">Grand Total:</td>
            {{-- Qty and Rate are intentionally left blank here: rows in this
                 table can be in different units (CTN, PCS, KG, etc.), so
                 summing or averaging across them would produce a number
                 with no real meaning. Only the currency columns below
                 (Taxable/Vat/Total) are genuinely additive. --}}
            <td></td>
            <td></td>
            @foreach($periods as $period)
                <td class="text-right">
                    {{ number_format($grandTotals[$period]['taxable'], $currencyDecimals ?? 2) }}
                </td>
            @endforeach
            <td class="text-right">
                {{ number_format($totalTaxAmt, $currencyDecimals ?? 2) }}
            </td>
            <td class="text-right">
                {{ number_format($totalAmount, $currencyDecimals ?? 2) }}
            </td>
        </tr>
    @else
        <tr>
            <td colspan="{{ isset($periods) ? (count($periods) + 7) : 9 }}" class="text-center">
                Sorry, No Records found!
            </td>
        </tr>
    @endif
                                        
                                    @elseif(isset($filter_type) && $filter_type == 'product-wise-detail')
                                        @if(isset($results) && count($results))
                                            @php
                                                $sum_quantity = 0;
                                                $sum_mrp = 0;
                                                $sum_taxable = 0;
                                                $sum_tax_amt = 0;
                                                $sum_amount = 0;
                                            @endphp
                                            
                                            @foreach($results as $key=>$res)
                                                @php
                                                    $sum_quantity += $res->total_quantity ?? 0;
                                                    $sum_mrp += $res->mrp ?? 0;
                                                    $sum_taxable += $res->total_taxable ?? 0;
                                                    $sum_tax_amt += $res->total_tax_amt ?? 0;
                                                    $sum_amount += $res->total_amount ?? 0;
                                                @endphp
                                                <tr>
                                                    <td>{{ $key+1 }}</td>
                                                    <td>{{ \Carbon\Carbon::parse($res->in_date ?? now())->format('d-m-Y') }}</td>
                                                    <td>{{ $res->invoice_no ?? 'N/A' }}</td>
                                                    <td>{{ $res->customer ?? 'N/A' }}</td>
                                                    <td>{{ $res->product_name ?? 'N/A' }}</td>
                                                    <td>{{ $res->product_type_name ?? 'N/A' }}</td>
                                                    <td>{{ $res->unit_name ?? 'N/A' }}</td>
                                                    <td class="text-right">{{ number_format($res->total_quantity ?? 0, 3) }}</td>
                                                    <td class="text-right">{{ number_format($res->mrp ?? 0, $currencyDecimals ?? 2) }}</td>
                                                    <td class="text-right">{{ number_format($res->total_taxable ?? 0, $currencyDecimals ?? 2) }}</td>
                                                    <td class="text-right">{{ number_format($res->total_tax_amt ?? 0, $currencyDecimals ?? 2) }}</td>
                                                    <td class="text-right">{{ number_format($res->total_amount ?? 0,  $currencyDecimals ??2) }}</td>
                                                    <td>{{ $res->username ?? 'N/A' }}</td>
                                                </tr>
                                            @endforeach
                                            
                                            <tr style="font-weight: bold; background-color: #f8f9fa;">
                                                <td colspan="7" class="text-right">Total:</td>
                                                {{-- Qty/Rate blanked: rows can span different units/products, so a summed Qty or averaged Rate here would be meaningless. --}}
                                                <td></td>
                                                <td></td>
                                                <td class="text-right">{{ number_format($sum_taxable, $currencyDecimals ?? 2) }}</td>
                                                <td class="text-right">{{ number_format($sum_tax_amt,  $currencyDecimals ?? 2) }}</td>
                                                <td class="text-right">{{ number_format($sum_amount, $currencyDecimals ?? 2) }}</td>
                                                <td></td>
                                            </tr>
                                        @else
                                            <tr>
                                                <td colspan="13" class="text-center">Sorry, No Records found!</td>
                                            </tr>
                                        @endif
                                        
                                    @else
                                        @if(isset($results) && count($results))
                                            @php
                                                $sum_quantity = 0;
                                                $sum_mrp = 0;
                                                $sum_taxable = 0;
                                                $sum_tax_amt = 0;
                                                $sum_amount = 0;
                                            @endphp
                                            
                                            @foreach($results as $key=>$res)
                                                @php
                                                    $sum_quantity += $res->total_quantity ?? 0;
                                                    $sum_mrp += $res->mrp ?? 0;
                                                    $sum_taxable += $res->total_taxable ?? 0;
                                                    $sum_tax_amt += $res->total_tax_amt ?? 0;
                                                    $sum_amount += $res->total_amount ?? 0;
                                                @endphp
                                                <tr>
                                                    <td>{{ $key+1 }}</td>
                                                    <td>{{ $res->product_name ?? 'N/A' }}</td>
                                                    <td>{{ $res->product_type_name ?? 'N/A' }}</td>
                                                    <td>{{ $res->unit_name ?? 'N/A' }}</td>
                                                    <td class="text-right">{{ number_format($res->total_quantity ?? 0, 3) }}</td>
                                                    <td class="text-right">{{ number_format($res->mrp ?? 0, $currencyDecimals ?? 2) }}</td>
                                                    <td class="text-right">{{ number_format($res->total_taxable ?? 0, $currencyDecimals ?? 2) }}</td>
                                                    <td class="text-right">{{ number_format($res->total_tax_amt ?? 0, $currencyDecimals ?? 2) }}</td>
                                                    <td class="text-right">{{ number_format($res->total_amount ?? 0, $currencyDecimals ?? 2) }}</td>
                                                </tr>
                                            @endforeach
                                            
                                            <tr style="font-weight: bold; background-color: #f8f9fa;">
                                                <td colspan="4" class="text-right">Total:</td>
                                                {{-- Qty/Rate blanked: rows can span different units/products, so a summed Qty or averaged Rate here would be meaningless. --}}
                                                <td></td>
                                                <td></td>
                                                <td class="text-right">{{ number_format($sum_taxable, $currencyDecimals ?? 2) }}</td>
                                                <td class="text-right">{{ number_format($sum_tax_amt, $currencyDecimals ?? 2) }}</td>
                                                <td class="text-right">{{ number_format($sum_amount, $currencyDecimals ?? 2) }}</td>
                                            </tr>
                                        @else
                                            <tr>
                                                <td colspan="9" class="text-center">Sorry, No Records found!</td>
                                            </tr>
                                        @endif
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Graph View -->
                    @if(isset($filter_type) && ($filter_type == 'customer-wise' || $filter_type == 'product-wise') && isset($periods) && count($periods))
                    <div id="graph-view" class="view-section" style="display: none;">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-body">
                                        <h4 class="card-title">
                                            @if($filter_type == 'customer-wise')
                                                Total Taxable Amount Trend
                                            @else
                                                Total Sales Amount Trend by Product
                                            @endif
                                        </h4>
                                        <canvas id="salesChart" style="height: 400px; width: 100%;"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        @php
                            // Calculate grand totals for graph
                            $graphGrandTotals = [];
                            if(isset($periods) && count($periods) && isset($results) && count($results)) {
                                foreach($periods as $period) {
                                    $graphGrandTotals[$period] = 0;
                                    foreach($results as $item) {
                                        if($filter_type == 'customer-wise') {
                                            $graphGrandTotals[$period] += $item['periods'][$period]['taxable'] ?? 0;
                                        } else {
                                            $graphGrandTotals[$period] += $item['periods'][$period]['amount'] ?? 0;
                                        }
                                    }
                                }
                            }
                            $totalGrandAmount = array_sum($graphGrandTotals);
                        @endphp
                        
                        @if(count($graphGrandTotals) > 0)
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-body">
                                        <h4 class="card-title">Summary Statistics</h4>
                                        <div class="table-responsive">
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th>Period</th>
                                                        <th class="text-right">
                                                            @if($filter_type == 'customer-wise')
                                                                Total Taxable Amount
                                                            @else
                                                                Total Sales Amount
                                                            @endif
                                                        </th>
                                                        <th class="text-right">Percentage of Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($periods as $period)
                                                        <tr>
                                                            <td>{{ $period }}</td>
                                                            <td class="text-right">{{ number_format($graphGrandTotals[$period] ?? 0, $currencyDecimals ?? 2) }}</td>
                                                            <td class="text-right">
                                                                @if($totalGrandAmount > 0)
                                                                    {{ number_format((($graphGrandTotals[$period] ?? 0) / $totalGrandAmount) * 100, $currencyDecimals ?? 2) }}%
                                                                @else
                                                                    0%
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    <tr style="font-weight: bold; background-color: #f8f9fa;">
                                                        <td>Total</td>
                                                        <td class="text-right">{{ number_format($totalGrandAmount, $currencyDecimals ?? 2) }}</td>
                                                        <td class="text-right">100%</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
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
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
    $(document).ready(function() {
        $('.select2').select2({
            placeholder: "Select an option",
            allowClear: true
        });
        
        // Dynamic column hiding based on filter type
        function adjustColumns() {
            const filterType = $('#filter_type').val();
            
            if (filterType === 'customer-wise') {
                $('#customer_id').closest('.col-md-3').show();
                $('#product_id').closest('.col-md-5').hide();
                $('#product_type').closest('.col-md-2').hide();
                $('#category_id').closest('.col-md-3').hide();
                $('#subcategory_id').closest('.col-md-3').hide();
                $('#split_type').closest('.col-md-3').show();
                $('#group_id').closest('.col-md-3').show();
            } else if (filterType === 'product-wise') {
                $('#customer_id').closest('.col-md-3').show();
                $('#product_id').closest('.col-md-5').show();
                $('#product_type').closest('.col-md-2').show();
                $('#category_id').closest('.col-md-3').show();
                $('#subcategory_id').closest('.col-md-3').show();
                $('#split_type').closest('.col-md-3').show();
                $('#group_id').closest('.col-md-3').show();
            } else if (filterType === 'product-wise-detail') {
                $('#customer_id').closest('.col-md-3').show();
                $('#product_id').closest('.col-md-5').show();
                $('#product_type').closest('.col-md-2').show();
                $('#category_id').closest('.col-md-3').show();
                $('#subcategory_id').closest('.col-md-3').show();
                $('#split_type').closest('.col-md-3').hide();
                $('#group_id').closest('.col-md-3').show();
            } else {
                $('#customer_id').closest('.col-md-3').show();
                $('#product_id').closest('.col-md-5').show();
                $('#product_type').closest('.col-md-2').show();
                $('#category_id').closest('.col-md-3').show();
                $('#subcategory_id').closest('.col-md-3').show();
                $('#split_type').closest('.col-md-3').hide();
                $('#group_id').closest('.col-md-3').show();
            }
        }
        
        function toggleSplit() {
            let type = $('#filter_type').val();
            if (type === 'customer-wise' || type === 'product-wise') {
                $('#split_type').closest('.col-md-3').show();
            } else {
                $('#split_type').closest('.col-md-3').hide();
            }
        }
        
        $('#filter_type').change(function() {
            adjustColumns();
            toggleSplit();
        });
        
        // Toggle between Report and Graph views
        $('.toggle-view').click(function() {
            let view = $(this).data('view');
            
            // Update button styles
            $('.toggle-view').removeClass('btn-primary').addClass('btn-secondary');
            $(this).removeClass('btn-secondary').addClass('btn-primary');
            
            // Show/hide views
            if (view === 'report') {
                $('#report-view').show();
                $('#graph-view').hide();
            } else if (view === 'graph') {
                $('#report-view').hide();
                $('#graph-view').show();
                
                // Initialize chart when graph view is shown
                @if(isset($filter_type) && ($filter_type == 'customer-wise' || $filter_type == 'product-wise') && isset($periods) && count($periods))
                    initializeChart();
                @endif
            }
        });
        
        // Initial calls
        adjustColumns();
        toggleSplit();
        
        // Initialize chart if graph is visible by default
        @if(isset($filter_type) && ($filter_type == 'customer-wise' || $filter_type == 'product-wise') && isset($periods) && count($periods) && isset($results) && count($results))
            initializeChart();
        @endif
    });
    
    let salesChart = null;
    
    function initializeChart() {
        const ctx = document.getElementById('salesChart').getContext('2d');
        
        // Destroy existing chart if it exists
        if (salesChart) {
            salesChart.destroy();
        }
        
        const filterType = @json(isset($filter_type) ? $filter_type : 'customer-wise');
        const periods = @json(isset($periods) ? $periods : []);
        let grandTotals = {};
        let itemsData = {};
        
        @if(isset($periods) && count($periods) && isset($results) && count($results))
            @foreach($periods as $period)
                @php
                    $total = 0;
                    $itemDetails = [];
                    foreach($results as $item) {
                        if($filter_type == 'customer-wise') {
                            $itemAmount = $item['periods'][$period]['taxable'] ?? 0;
                            $total += $itemAmount;
                            $itemDetails[] = [
                                'name' => $item['customer'],
                                'amount' => $itemAmount,
                                'salesman' => $item['salesman']
                            ];
                        } else {
                            $itemAmount = $item['periods'][$period]['amount'] ?? 0;
                            $total += $itemAmount;
                            $itemDetails[] = [
                                'name' => $item['product_name'],
                                'amount' => $itemAmount,
                                'product_type' => $item['product_type']
                            ];
                        }
                    }
                    $itemsData['{{ $period }}'] = $itemDetails;
                @endphp
                grandTotals['{{ $period }}'] = {{ $total }};
            @endforeach
        @endif
        
        // Extract period labels and values
        const labels = periods;
        const data = labels.map(period => grandTotals[period] || 0);
        
        // Generate colors based on split type
        const splitType = @json(isset($split_type) ? $split_type : 'monthly');
        let borderColor, backgroundColor;
        
        switch(splitType) {
            case 'monthly':
                borderColor = 'rgb(75, 192, 192)';
                backgroundColor = 'rgba(75, 192, 192, 0.2)';
                break;
            case 'quarterly':
                borderColor = 'rgb(255, 159, 64)';
                backgroundColor = 'rgba(255, 159, 64, 0.2)';
                break;
            case 'half-yearly':
                borderColor = 'rgb(153, 102, 255)';
                backgroundColor = 'rgba(153, 102, 255, 0.2)';
                break;
            case 'yearly':
                borderColor = 'rgb(255, 99, 132)';
                backgroundColor = 'rgba(255, 99, 132, 0.2)';
                break;
            default:
                borderColor = 'rgb(54, 162, 235)';
                backgroundColor = 'rgba(54, 162, 235, 0.2)';
        }
        
        const chartTitle = filterType === 'customer-wise' ? 'Total Taxable Amount' : 'Total Sales Amount';
        
        // Create new chart with enhanced tooltip
        salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: chartTitle,
                    data: data,
                    borderColor: borderColor,
                    backgroundColor: backgroundColor,
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 5,
                    pointHoverRadius: 8,
                    pointBackgroundColor: borderColor,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: borderColor,
                    pointHoverBorderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    tooltip: {
                        enabled: true,
                        mode: 'index',
                        intersect: false,
                        backgroundColor: 'rgba(0, 0, 0, 0.85)',
                        titleColor: '#fff',
                        titleFont: {
                            size: 14,
                            weight: 'bold'
                        },
                        bodyColor: '#fff',
                        bodyFont: {
                            size: 13
                        },
                        borderColor: borderColor,
                        borderWidth: 2,
                        cornerRadius: 8,
                        displayColors: true,
                        callbacks: {
                            title: function(tooltipItems) {
                                const period = tooltipItems[0].label;
                                const splitTypeText = splitType.charAt(0).toUpperCase() + splitType.slice(1);
                                return `${splitTypeText} Period: ${period}`;
                            },
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                const amount = context.parsed.y;
                                label += '' + amount.toLocaleString('en-IN', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                });
                                
                                const total = data.reduce((a, b) => a + b, 0);
                                if (total > 0) {
                                    const percentage = ((amount / total) * 100).toFixed(2);
                                    label += ` (${percentage}% of total)`;
                                }
                                
                                return label;
                            },
                            afterBody: function(tooltipItems) {
                                const period = tooltipItems[0].label;
                                const items = itemsData[period] || [];
                                
                                if (items.length === 0) return [];
                                
                                const titleText = filterType === 'customer-wise' ? 'Customer Breakdown' : 'Product Breakdown';
                                const separator = ['', `────────── ${titleText} ──────────`];
                                
                                const sortedItems = [...items].sort((a, b) => b.amount - a.amount);
                                
                                const itemLines = sortedItems.slice(0, 5).map(item => {
                                    const amountFormatted = '' + item.amount.toLocaleString('en-IN', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    });
                                    if (filterType === 'customer-wise') {
                                        return `${item.name}: ${amountFormatted} (Executive: ${item.salesman})`;
                                    } else {
                                        return `${item.name}: ${amountFormatted} (Type: ${item.product_type})`;
                                    }
                                });
                                
                                if (sortedItems.length > 5) {
                                    itemLines.push(`... and ${sortedItems.length - 5} more ${filterType === 'customer-wise' ? 'customers' : 'products'}`);
                                }
                                
                                return [...separator, ...itemLines];
                            },
                            footer: function(tooltipItems) {
                                const period = tooltipItems[0].label;
                                const items = itemsData[period] || [];
                                if (items.length > 0) {
                                    const label = filterType === 'customer-wise' ? 'Customers' : 'Products';
                                    return `Total ${label}: ${items.length}`;
                                }
                                return '';
                            }
                        }
                    },
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                size: 12,
                                weight: 'bold'
                            },
                            usePointStyle: true,
                            boxWidth: 10
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Amount',
                            font: {
                                size: 12,
                                weight: 'bold'
                            },
                            color: '#666'
                        },
                        ticks: {
                            callback: function(value) {
                                return ' ' + value.toLocaleString('en-IN');
                            },
                            font: {
                                size: 11
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: true
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: splitType.charAt(0).toUpperCase() + splitType.slice(1) + ' Period',
                            font: {
                                size: 12,
                                weight: 'bold'
                            },
                            color: '#666'
                        },
                        ticks: {
                            font: {
                                size: 11,
                                weight: 'bold'
                            },
                            maxRotation: 45,
                            minRotation: 45
                        },
                        grid: {
                            display: false
                        }
                    }
                },
                hover: {
                    mode: 'index',
                    intersect: false,
                    animationDuration: 400,
                    onHover: function(event, chartElement) {
                        event.native.target.style.cursor = chartElement[0] ? 'pointer' : 'default';
                    }
                },
                animation: {
                    duration: 1000,
                    easing: 'easeInOutQuart'
                },
                layout: {
                    padding: {
                        top: 20,
                        bottom: 10,
                        left: 10,
                        right: 20
                    }
                }
            }
        });
    }
    
  function exportTableToExcel(tableID, reportName) {
    let table = document.getElementById(tableID);
    let clonedTable = table.cloneNode(true);
    
    // Remove action column if exists
    let actionColIndex = -1;
    const headerCells = clonedTable.rows[0].cells;
    
    for (let i = 0; i < headerCells.length; i++) {
        if (headerCells[i].innerText.trim().toLowerCase() === 'action') {
            actionColIndex = i;
            break;
        }
    }
    
    if (actionColIndex !== -1) {
        for (let row of clonedTable.rows) {
            if (actionColIndex < row.cells.length) {
                row.deleteCell(actionColIndex);
            }
        }
    }
    
    // Mark specific columns that should be treated as TEXT (not numbers)
    // Usually columns: SLNO, Product, Customer, Type, Unit, Sales Executive
    const textColumns = ['slno', 'product', 'customer', 'type', 'unit', 'sales executive', 'invoice no', 'invoice date'];
    
    for (let i = 0; i < clonedTable.rows.length; i++) {
        for (let j = 0; j < clonedTable.rows[i].cells.length; j++) {
            let cell = clonedTable.rows[i].cells[j];
            let cellText = cell.innerText.trim();
            
            // Get header text to determine column type
            let headerText = '';
            if (i === 0) {
                // First row is header
                headerText = cellText.toLowerCase();
            } else if (clonedTable.rows[0] && clonedTable.rows[0].cells[j]) {
                headerText = clonedTable.rows[0].cells[j].innerText.trim().toLowerCase();
            }
            
            // Check if this column should be treated as text
            let isTextColumn = textColumns.some(col => headerText.includes(col));
            
            // For first column (SLNO) - treat as text
            if (j === 0 || isTextColumn) {
                // Add a zero-width space or apostrophe to force text format
                if (cellText !== '' && !isNaN(cellText) && cellText.length > 0) {
                    // If it looks like a number but should be text, add apostrophe
                    cell.innerText = "'" + cellText;
                }
            }
            
            // Preserve alignment
            if (cell.classList.contains('text-right') || 
                (cell.parentElement && cell.parentElement.classList && 
                 cell.parentElement.classList.contains('text-right'))) {
                cell.style.textAlign = 'right';
            } else if (cell.classList.contains('text-center')) {
                cell.style.textAlign = 'center';
            } else if (j === 0) {
                // SLNO column - center align
                cell.style.textAlign = 'center';
            }
            
            // Preserve font weight for totals
            if (cellText.toLowerCase().includes('total') || 
                cellText.toLowerCase().includes('grand total')) {
                cell.style.fontWeight = 'bold';
                if (i === clonedTable.rows.length - 1) {
                    cell.style.backgroundColor = '#f8f9fa';
                }
            }
        }
    }
    
    // Style header row
    for (let i = 0; i < clonedTable.rows[0].cells.length; i++) {
        let headerCell = clonedTable.rows[0].cells[i];
        headerCell.style.fontWeight = 'bold';
        headerCell.style.backgroundColor = '#4B9CD3';
        headerCell.style.color = 'white';
        headerCell.style.textAlign = 'center';
    }
    
    // Create workbook
    let workbook = XLSX.utils.book_new();
    let worksheet = XLSX.utils.table_to_sheet(clonedTable, { 
        sheet: "Sales Summary",
        raw: false  // Important: false to preserve text formatting
    });
    
    // Auto-size columns
    const colWidths = [];
    for (let i = 0; i < clonedTable.rows[0].cells.length; i++) {
        let maxWidth = 10;
        for (let row of clonedTable.rows) {
            let cellText = row.cells[i]?.innerText || '';
            // Remove apostrophe for width calculation
            if (cellText.startsWith("'")) {
                cellText = cellText.substring(1);
            }
            maxWidth = Math.max(maxWidth, cellText.length);
        }
        colWidths.push({ wch: Math.min(maxWidth + 2, 30) });
    }
    worksheet['!cols'] = colWidths;
    
    // Process all cells to ensure proper formatting
    const range = XLSX.utils.decode_range(worksheet['!ref'] || 'A1:A1');
    for (let rowNum = range.s.r; rowNum <= range.e.r; rowNum++) {
        for (let colNum = range.s.c; colNum <= range.e.c; colNum++) {
            const cellAddress = XLSX.utils.encode_cell({ r: rowNum, c: colNum });
            const cell = worksheet[cellAddress];
            
            if (cell && cell.t === 's' && typeof cell.v === 'string') {
                // Check if this cell should be text (starts with apostrophe)
                if (cell.v.startsWith("'")) {
                    // Remove the apostrophe but keep as text
                    cell.v = cell.v.substring(1);
                    cell.t = 's'; // Keep as string/text
                    cell.z = '@'; // Text format
                }
                
                // For numeric-looking values in text columns, ensure they stay as text
                if (rowNum > 0) { // Not header row
                    let headerText = '';
                    if (worksheet[XLSX.utils.encode_cell({ r: 0, c: colNum })] && 
                        worksheet[XLSX.utils.encode_cell({ r: 0, c: colNum })].v) {
                        headerText = String(worksheet[XLSX.utils.encode_cell({ r: 0, c: colNum })].v).toLowerCase();
                    }
                    
                    let isTextCol = textColumns.some(col => headerText.includes(col)) || colNum === 0;
                    
                    if (isTextCol) {
                        // Keep as text even if it looks like a number
                        cell.t = 's';
                        cell.z = '@'; // Force text format
                    } else {
                        // For numeric columns, try to convert to number
                        let numValue = parseFloat(cell.v.replace(/,/g, ''));
                        if (!isNaN(numValue) && isFinite(numValue) && cell.v !== '') {
                            cell.t = 'n';
                            cell.v = numValue;
                            cell.z = '0.00';
                        }
                    }
                }
            }
        }
    }
    
    XLSX.utils.book_append_sheet(workbook, worksheet, "Sales Summary");
let fromDate = document.getElementById('from_date') 
    ? document.getElementById('from_date').value 
    : '';

let toDate = document.getElementById('to_date') 
    ? document.getElementById('to_date').value 
    : '';

let fileName = `Sales_Summary`;

if (fromDate && toDate) {
    fileName += `_${fromDate}_to_${toDate}`;
}

XLSX.writeFile(workbook, `${fileName}.xlsx`);
}
</script>
<style>
    .table th.text-right, 
    .table td.text-right {
        text-align: right !important;
    }
    .table th.text-center, 
    .table td.text-center {
        text-align: center !important;
    }
    .table th.text-left, 
    .table td.text-left {
        text-align: left !important;
    }
    
    /* For Excel export */
    @media print {
        .table th.text-right, 
        .table td.text-right {
            text-align: right !important;
        }
    }
</style>
<style>
    .table-responsive {
        overflow-x: auto;
    }
    .table th, .table td {
        white-space: nowrap;
        padding: 8px;
    }
    .text-right {
        text-align: right !important;
    }
    .font-weight-bold {
        font-weight: bold;
    }
    .mt-2 {
        margin-top: 10px;
    }
    .select2-container {
        width: 100% !important;
    }
    .submitbutton {
        display: flex;
        gap: 10px;
    }
    .alert {
        margin-top: 20px;
    }
    .view-section {
        margin-top: 20px;
    }
    .btn-group .btn {
        margin-left: 5px;
    }
    #salesChart {
        max-height: 400px;
    }
</style>
@endsection