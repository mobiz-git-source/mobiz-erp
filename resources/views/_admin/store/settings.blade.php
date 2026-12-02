@extends('admin::layouts.layout')
@section('content')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel">
<div class="content-wrapper">
<div class="col-12 grid-margin createtable">
              <div class="card">
                <div class="card-body">
           
                  
                        <div class="row">
                        <div class="col-md-6">
                                 <h4 class="card-title"> Company Settings</h4>
                        </div>
                          
                        <div class="col-md-6">
                        </div>
                    </div>
                    
                    <div class="row">
                    <br>
                   </div>
                
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
          
        </div>
        <form class="form-sample" action="{{ route('admin.store.settings') }}" method="post" enctype="multipart/form-data">
        {{ csrf_field() }}
        <input type="hidden" name="store_id" value="{{ $storeId }}">
                    <div class="row">
                    <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Vat/No Vat</label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg" name="vat_no_vat">
                <option value="Disable" {{ $settings && $settings->vat_no_vat == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->vat_no_vat == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
                          </div>
                        </div>
                      </div>

                      
                    <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">SO Rate  </label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg" name="so_rate">
                <option value="LastRate" {{ $settings && $settings->so_rate == 'LastRate' ? 'selected' : '' }}>Last Sale Rate</option>
                <option value="Master" {{ $settings && $settings->so_rate == 'Master' ? 'selected' : '' }}>Master</option>
            </select>
                          </div>
                        </div>
                      </div>
                           
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Sales Rate   </label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg" name="sales_rate">
                <option value="LastRate" {{ $settings && $settings->sales_rate == 'LastRate' ? 'selected' : '' }}>Last Sale Rate</option>
                <option value="Master" {{ $settings && $settings->sales_rate == 'Master' ? 'selected' : '' }}>Master</option>
            </select>
                          </div>
                        </div>
                      </div>
             
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Attendance   </label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg" name="attendance">
                                <option value="Required" {{ $settings && $settings->attendance == 'Required' ? 'selected' : '' }}>Required</option>
                            <option value="NotRequired" {{ $settings && $settings->attendance == 'NotRequired' ? 'selected' : '' }}>Not Required</option>
                             </select>
                          </div>
                        </div>
                      </div>

                      <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Discount</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="discount">
                <option value="Disable" {{ $settings && $settings->discount == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->discount == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
        </div>
    </div>
    </div>
  <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Validate Qty in SO</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="validate_qty_in_so">
                <option value="No" {{ $settings && $settings->validate_qty_in_so == 'No' ? 'selected' : '' }}>No</option>
                <option value="Yes" {{ $settings && $settings->validate_qty_in_so == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>
    </div>
 </div>

 <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Validate Qty in Sales</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="validate_qty_in_sales">
                <option value="No" {{ $settings && $settings->validate_qty_in_sales == 'No' ? 'selected' : '' }}>No</option>
                <option value="Yes" {{ $settings && $settings->validate_qty_in_sales == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>
    </div>
 </div>

 <div class="col-md-12">
 <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Integration Type</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="integration_type">
                <option value="NA" {{ $settings && $settings->integration_type == 'NA' ? 'selected' : '' }}>NA</option>
                <option value="Tally" {{ $settings && $settings->integration_type == 'Tally' ? 'selected' : '' }}>Tally</option>
                <option value="Xact" {{ $settings && $settings->integration_type == 'Xact' ? 'selected' : '' }}>Xact</option>
            </select>
        </div>
    </div>
    </div>
    
    <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">SO Integration</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="so_integration">
                <option value="NA" {{ $settings && $settings->so_integration == 'NA' ? 'selected' : '' }}>NA</option>
                <option value="Yes" {{ $settings && $settings->so_integration == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Invoice Integration</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="invoice_integration">
                <option value="NA" {{ $settings && $settings->invoice_integration == 'NA' ? 'selected' : '' }}>NA</option>
                <option value="Yes" {{ $settings && $settings->invoice_integration == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Auto Offload for Return</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="auto_offload_for_return">
                <option value="No" {{ $settings && $settings->auto_offload_for_return == 'No' ? 'selected' : '' }}>No</option>
                <option value="Yes" {{ $settings && $settings->auto_offload_for_return == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Recent Sales Order</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="recent_sales_order">
                <option value="Disable" {{ $settings && $settings->recent_sales_order == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->recent_sales_order == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Salesman Wise Sales Order</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="salesman_wise_sales_order">
                <option value="Disable" {{ $settings && $settings->salesman_wise_sales_order == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->salesman_wise_sales_order == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Sales Order Summary</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="sales_order_summary">
                <option value="Disable" {{ $settings && $settings->sales_order_summary == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->sales_order_summary == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Sales Order Percentage Summary</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="sales_order_percentage_summary">
                <option value="Disable" {{ $settings && $settings->sales_order_percentage_summary == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->sales_order_percentage_summary == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Recent Sales</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="recent_sales">
                <option value="Disable" {{ $settings && $settings->recent_sales == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->recent_sales == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Salesman Wise Sales</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="salesman_wise_sales">
                <option value="Disable" {{ $settings && $settings->salesman_wise_sales == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->salesman_wise_sales == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Sales Summary</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="sales_summary">
                <option value="Disable" {{ $settings && $settings->sales_summary == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->sales_summary == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Sales Percentage Summary</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="sales_percentage_summary">
                <option value="Disable" {{ $settings && $settings->sales_percentage_summary == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->sales_percentage_summary == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Printer</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="printer">
                <option value="Bluetooth" {{ $settings && $settings->printer == 'Bluetooth' ? 'selected' : '' }}>Bluetooth</option>
                <option value="Wifi" {{ $settings && $settings->printer == 'Wifi' ? 'selected' : '' }}>Wifi</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Barcode In Invoice</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="barcode_in_invoice">
                <option value="No" {{ $settings && $settings->barcode_in_invoice == 'No' ? 'selected' : '' }}>No</option>
                <option value="Yes" {{ $settings && $settings->barcode_in_invoice == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Multi Branch</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="multibranch">
                <option value="No" {{ $settings && $settings->multibranch == 'No' ? 'selected' : '' }}>No</option>
                <option value="Yes" {{ $settings && $settings->multibranch == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>
    </div>
    </div>
    
    <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Account Posting</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="account_posting">
                <option value="No" {{ $settings && $settings->account_posting == 'No' ? 'selected' : '' }}>No</option>
                <option value="Yes" {{ $settings && $settings->account_posting == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>
    </div>
    </div>
    @if(\Illuminate\Support\Facades\Schema::hasColumn('store_settings', 'inventory_required'))
    {{-- (2026-11-18) van stock moves through the ERP warehouse (VanLoad): switch on only after the opening warehouse stock is entered --}}
    <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label">Inventory in ERP</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="inventory_required">
                <option value="No" {{ ($settings->inventory_required ?? 'No') !== 'Yes' ? 'selected' : '' }}>No</option>
                <option value="Yes" {{ ($settings->inventory_required ?? 'No') === 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
            <small class="text-muted">Yes: loading a van takes the goods out of the warehouse and offloads put them back. Switch on only after the company's opening warehouse stock is entered.</small>
        </div>
    </div>
    </div>
    @endif
    
    <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Allow New Product</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="allow_new_product">
                <option value="Disable" {{ $settings && $settings->allow_new_product == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->allow_new_product == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
        </div>
    </div>
    </div>
     <div class="col-md-12">
                      <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Slow & Fast Moving Items</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="slow_fast_moving_items">
                <option value="Disable" {{ $settings && $settings->slow_fast_moving_items == 'Disable' ? 'selected' : '' }}>Disable</option>
                <option value="Enable" {{ $settings && $settings->slow_fast_moving_items == 'Enable' ? 'selected' : '' }}>Enable</option>
            </select>
        </div>
    </div>
    </div>

        <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Allow Back Date</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="allow_back_date">
                <option value="No" {{ $settings && $settings->allow_back_date == 'No' ? 'selected' : '' }}>No</option>
                <option value="Yes" {{ $settings && $settings->allow_back_date == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>
    </div>
    </div>

    <!-- Add after the "Allow Back Date" field -->
<div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Route Applicable</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="route_applicable">
                <option value="Yes" {{ $settings && $settings->route_applicable == 'Yes' ? 'selected' : '' }}>Yes</option>
                <option value="No" {{ $settings && $settings->route_applicable == 'No' ? 'selected' : '' }}>No</option>
            </select>
        </div>
    </div>
</div>

  <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Invoice No Format</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="invoice_no_format">
                <option value="without year" {{ $settings && $settings->invoice_no_format == 'without year' ? 'selected' : '' }}>Without year</option>
                <option value="with year" {{ $settings && $settings->invoice_no_format == 'with year' ? 'selected' : '' }}>With year</option>
            </select>
        </div>
    </div>
    </div>

    <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">QC at GRN</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="qc_at_grn">
                <option value="Required " {{ $settings && $settings->qc_at_grn == 'Required ' ? 'selected' : '' }}>Required </option>
                <option value="Not Required" {{ $settings && $settings->qc_at_grn == 'Not Required' ? 'selected' : '' }}>Not Required</option>
            </select>
        </div>
    </div>
</div>
<!-- Salesman selection field (conditional)
<div class="col-md-12" id="routeSalesmanField" style="{{ $settings && $settings->route_applicable == 'No' ? '' : 'display: none;' }}">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required"> Salesman</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" name="salesman_id" {{ $settings && $settings->route_applicable == 'No' ? 'required' : '' }}>
                <option value="">Select Salesman</option>
                @foreach($salesmen as $salesman)
                    <option value="{{ $salesman->id }}"
                        {{ $settings && $settings->salesman_id == $salesman->id ? 'selected' : '' }}>
                        {{ $salesman->name }} 
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div> -->

                      </div>

                
                <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Submit<i class="fas fa-save"></i>


</button>
                    </div>
                    
                    
                    
                  </form>
                </div>
              </div>
            </div>
          </div>
            </div>
               
@endsection
@section('script')
<script> 
$(document).ready(function() {
    $('#username').val('');
    $('#password').val('');
       
});
</script>
@endsection