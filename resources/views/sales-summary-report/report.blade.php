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
                    
                     
                <style>
                  .ss-filters { background:#f7f8fc; border:1px solid #e6e8ef; border-radius:12px; padding:14px 16px 4px; margin-bottom:16px; }
                  .ss-grid { display:grid; grid-template-columns:repeat(6, minmax(0, 1fr)); gap:10px 14px; align-items:end; }
                  .ss-field { margin-bottom:10px; min-width:0; }
                  .ss-field.span-2 { grid-column:span 2; }
                  .ss-field label { display:block; font-size:12px; font-weight:600; color:#4a5060; margin-bottom:4px; text-transform:none; letter-spacing:0; }
                  .ss-filters .form-control { height:36px; min-height:36px; padding:5px 10px; font-size:13px; border-radius:8px; border-color:#d9dce5; }
                  .ss-filters .select2-container { width:100% !important; }
                  .ss-filters .select2-container--default .select2-selection--single { height:36px !important; border:1px solid #d9dce5 !important; border-radius:8px !important; display:flex; align-items:center; background:#fff; }
                  .ss-filters .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:normal !important; padding-left:10px; padding-right:40px; width:100%; font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
                  .ss-filters .select2-container--default .select2-selection--single .select2-selection__arrow { top:2px !important; right:6px; height:32px !important; }
                  .ss-filters .select2-container--default .select2-selection--single .select2-selection__clear { position:absolute; right:24px; margin:0; }
                  .ss-filters select.select2-hidden-accessible { position:absolute !important; width:1px !important; height:1px !important; min-height:0 !important; padding:0 !important; border:0 !important; overflow:hidden !important; clip:rect(0 0 0 0) !important; }
                  .ss-actions { display:flex; gap:8px; }
                  .ss-actions .btn { height:36px; border-radius:8px; display:inline-flex; align-items:center; gap:6px; padding:0 16px; font-weight:600; }
                  .ss-actions .btn-light { border:1px solid #d9dce5; background:#fff; }
                  @media (max-width: 1199px) { .ss-grid { grid-template-columns:repeat(3, minmax(0, 1fr)); } }
                  @media (max-width: 767px)  { .ss-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
                  @media (max-width: 480px)  { .ss-grid { grid-template-columns:1fr; } .ss-field.span-2 { grid-column:auto; } }
                </style>
                <form class="form-sample ss-filters" action="{{ url('warehouse-sales-summary') }}" method="get">
                  <div class="ss-grid">
                    <div class="ss-field span-2">
                      <label for="product_id">Product</label>
                      <select class="form-control select2" name="product_id" id="product_id" data-placeholder="All products">
                        <option value="0">All products</option>
                        @foreach($products as $product)
                          <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>{{ $product->name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="ss-field">
                      <label for="product_type">Type</label>
                      <select class="form-control" name="product_type" id="product_type">
                        <option value="0">All types</option>
                        @foreach($productTypes as $producttype)
                          <option value="{{ $producttype->id }}" {{ request('product_type') == $producttype->id ? 'selected' : '' }}>{{ $producttype->name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="ss-field">
                      <label for="ss_from">From</label>
                      <input type="date" id="ss_from" name="from_date" class="form-control" value="{{ request('from_date', \Carbon\Carbon::now()->format('Y-m-d')) }}">
                    </div>
                    <div class="ss-field">
                      <label for="ss_to">To</label>
                      <input type="date" id="ss_to" name="to_date" class="form-control" value="{{ request('to_date', \Carbon\Carbon::now()->format('Y-m-d')) }}">
                    </div>
                    <div class="ss-field">
                      <label for="filter_type">View</label>
                      <select class="form-control" name="filter_type" id="filter_type">
                        <option value="product-wise" {{ request('filter_type', 'product-wise') == 'product-wise' ? 'selected' : '' }}>Product wise</option>
                        <option value="product-wise-detail" {{ request('filter_type') == 'product-wise-detail' ? 'selected' : '' }}>Product wise detail</option>
                        <option value="summary" {{ request('filter_type') == 'summary' ? 'selected' : '' }}>Customer summary</option>
                      </select>
                    </div>

                    <div class="ss-field">
                      <label for="category_id">Category</label>
                      <select class="form-control select2" name="category_id" id="category_id" data-placeholder="All categories">
                        <option value="0">All categories</option>
                        @foreach($category as $cate)
                          <option value="{{ $cate->id }}" {{ request('category_id') == $cate->id ? 'selected' : '' }}>{{ $cate->name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="ss-field">
                      <label for="subcategory_id">Sub category</label>
                      <select class="form-control select2" name="subcategory_id" id="subcategory_id" data-placeholder="All sub categories">
                        <option value="0">All sub categories</option>
                        @foreach($subCategory as $subcate)
                          <option value="{{ $subcate->id }}" {{ request('subcategory_id') == $subcate->id ? 'selected' : '' }}>{{ $subcate->name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="ss-field span-2">
                      <label for="group_id">Customer group</label>
                      <select class="form-control select2" name="group_id" id="group_id" data-placeholder="All groups">
                        <option value="0">All groups</option>
                        @foreach($customerGroups as $groups)
                          <option value="{{ $groups->id }}" {{ request('group_id') == $groups->id ? 'selected' : '' }}>{{ $groups->name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="ss-field span-2">
                      <div class="ss-actions">
                        <button type="submit" class="btn btn-primary submit"><i class="mdi mdi-magnify"></i> Get report</button>
                        {{-- Excel: every row of the filter (server export), not just the page --}}
                        <a class="btn btn-light" id="myexel" title="Download all rows (Excel / CSV)"
                           href="{{ url('warehouse-sales-summary') . '?' . http_build_query(array_merge(request()->except(['_token', 'export']), ['export' => 'csv'])) }}">
                          <i class="fa fa-file-excel-o" style="color:#1d6f42;"></i> Excel
                        </a>
                      </div>
                    </div>
                  </div>
                </form>      
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif

                 
                  <p class="card-description">
                
                  </p>
                  @php $ft = $filter_type ?? 'product-wise'; @endphp
                  <style>
                    #value-table td.num, #value-table th.num { text-align:right; white-space:nowrap; }
                    #value-table tfoot td { font-weight:700; border-top:2px solid #dee2e6; }
                  </style>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table" style="width:100%">
                      <thead>
                        <tr>
                          <th>SLNO</th>
                          @if ($ft === 'summary')
                            <th>Customer</th>
                          @endif
                          @if ($ft === 'product-wise-detail')
                            <th>Invoice Date</th>
                            <th>Invoice No</th>
                          @endif
                          @if ($ft !== 'summary')
                            <th>Product</th>
                            <th>Type</th>
                            <th>Unit</th>
                            <th class="num">Qty</th>
                            <th class="num">Base Qty</th>
                          @endif
                          <th class="num">Amount</th>
                          <th class="num">Vat</th>
                          <th class="num">Total</th>
                        </tr>
                      </thead>
                      <tbody></tbody>
                      <tfoot>
                        <tr>
                          <td>Total</td>
                          @if ($ft === 'summary')<td></td>@endif
                          @if ($ft === 'product-wise-detail')<td></td><td></td>@endif
                          @if ($ft !== 'summary')
                            <td></td><td></td><td></td>
                            <td class="num" id="tot_qty">0</td>
                            <td class="num" id="tot_bqty">0</td>
                          @endif
                          <td class="num" id="tot_taxable">0</td>
                          <td class="num" id="tot_vat">0</td>
                          <td class="num" id="tot_amount">0</td>
                        </tr>
                      </tfoot>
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
    $(document).ready(function() {
        $('.ss-filters .select2').each(function () {
            $(this).select2({ placeholder: $(this).data('placeholder') || 'All', allowClear: false, width: '100%' });
        });
    });
</script>
<script>
// ✅ (2026-10-23) rows load a page at a time from the server (with search,
// sorting and totals for the whole filter) - see warehouse_sales_summary()
$(function () {
    var ft = @json($filter_type ?? 'product-wise');
    var cols = [{ data: 'slno', orderable: false }];
    if (ft === 'summary') cols.push({ data: 'customer' });
    if (ft === 'product-wise-detail') cols.push({ data: 'in_date' }, { data: 'invoice_no' });
    if (ft !== 'summary') {
        cols.push({ data: 'product_name' }, { data: 'type_name' }, { data: 'unit_name' },
                  { data: 'total_quantity', className: 'num' }, { data: 'total_base_quantity', className: 'num' });
    }
    cols.push({ data: 'total_taxable', className: 'num' }, { data: 'total_tax_amt', className: 'num' },
              { data: 'total_amount', className: 'num' });

    var params = @json(request()->except(['_token', 'export', 'draw']));
    params.filter_type = ft;

    $('#value-table').DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        pageLength: 50,
        lengthMenu: [[25, 50, 100, 250, 500], [25, 50, 100, 250, 500]],
        order: [[1, 'asc']],
        ajax: {
            url: @json(url('warehouse-sales-summary')),
            type: 'GET',
            data: function (d) { return $.extend(d, params); },
            dataSrc: function (json) {
                if (json.error) { alert('Sales summary: ' + json.error); }
                var t = json.totals || {};
                $('#tot_qty').text(t.total_quantity || 0);
                $('#tot_bqty').text(t.total_base_quantity || 0);
                $('#tot_taxable').text(t.total_taxable || 0);
                $('#tot_vat').text(t.total_tax_amt || 0);
                $('#tot_amount').text(t.total_amount || 0);
                return json.data || [];
            }
        },
        columns: cols,
        language: { emptyTable: 'Sorry, No Records found!' }
    });
});
</script>
<!-- <script>
    $(document).ready(function () {
        $('#category_id').on('change', function () {
            var categoryId = $(this).val();
            $('#subcategory_id').html('<option value="0">Loading...</option>');

            if (categoryId > 0) {
                $.ajax({
                    url: '{{ route("get.subcategories") }}',
                    type: 'GET',
                    data: { category_id: categoryId },
                    success: function (response) {
                        $('#subcategory_id').empty().append('<option value="0">Select Sub Category</option>');
                        $.each(response, function (key, subcat) {
                            $('#subcategory_id').append('<option value="' + subcat.id + '">' + subcat.name + '</option>');
                        });
                    },
                    error: function () {
                        $('#subcategory_id').html('<option value="0">Error loading</option>');
                    }
                });
            } else {
                $('#subcategory_id').html('<option value="0">Select Sub Category</option>');
            }
        });
    });
</script> -->

@endsection
