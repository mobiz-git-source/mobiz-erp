@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
  .required:after {
    content:" *";
    color: red;
  }
  .form-row {
    margin-bottom: 15px;
  }

  /* Modal styles */
  .modal-content {
    border-radius: 10px;
  }

  .modal-header {
    background: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
  }

  .modal-header .modal-title {
    color: #333;
    font-weight: 600;
  }

  .upload-area {
    border: 2px dashed #ddd;
    padding: 20px;
    text-align: center;
    border-radius: 10px;
    background: #fafafa;
    transition: all 0.3s ease;
  }

  .upload-area:hover {
    border-color: #4B49AC;
    background: #f5f5ff;
  }

  .upload-area .upload-icon {
    font-size: 36px;
    color: #4B49AC;
    margin-bottom: 10px;
  }

  .upload-area .upload-text {
    font-size: 15px;
    color: #666;
  }

  .upload-area .upload-subtext {
    font-size: 12px;
    color: #999;
    margin-top: 5px;
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New Invoice</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('other-invoice.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
          <div class="row">
            <div class="col-md-6">
              
            </div>
            <div class="col-md-6 heading text-right">
              <button type="button" class="btn btn-outline-primary btn-sm mr-2" data-toggle="modal" data-target="#uploadModal">
                <i class="mdi mdi-upload"></i> Bulk Upload Opening Balance
              </button>
              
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

          <!-- Upload Opening Balance Modal -->
          <div class="modal fade" id="uploadModal" tabindex="-1" role="dialog" aria-labelledby="uploadModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title" id="uploadModalLabel">
                    <i class="mdi mdi-upload"></i> Bulk Upload Opening Balance
                  </h5>
                  <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                  </button>
                </div>
                <div class="modal-body">
                  <div class="upload-area mb-3">
                    <div class="upload-icon">
                      <i class="mdi mdi-file-excel"></i>
                    </div>
                    <div class="upload-text">
                      <strong>Upload your CSV file here</strong>
                    </div>
                    <div class="upload-subtext">
                      Supported formats: .csv, .xlsx, .xls (Max size: 2MB)
                    </div>
                  </div>

                  <p class="mb-3">
                    <a href="{{ route('download-template') }}" class="btn btn-link p-0" id="downloadTemplateBtn">
                      <i class="mdi mdi-download"></i> Download Template
                    </a>
                  </p>

                  <form action="{{ route('previewOpeningBalance') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
                    @csrf
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                    <div class="form-group">
                      <label for="file">Choose File</label>
                      <input type="file" name="file" id="file" class="form-control-file" accept=".csv,.xlsx,.xls" required>
                      <small class="form-text text-muted">Please use the template format for a successful upload</small>
                    </div>
                  </form>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                 <button type="submit" form="uploadForm" class="btn btn-primary">
    <i class="mdi mdi-eye"></i> Preview
</button>
                </div>
              </div>
            </div>
          </div>

          <form class="form-sample" action="{{ route('other-invoice.store') }}" method="post" enctype="multipart/form-data" id="invoiceForm">
            @csrf
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <!-- Row 1: Invoice Date, Customer, Invoice Number -->
            <div class="row form-row">
              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Invoice Date</label>
                  <input type="date" class="form-control" name="invoice_date" required value="{{ old('invoice_date') }}" />
                </div>
              </div>

              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Customer</label>
                  <select class="form-control searchable-dropdown" id="customer_id" name="customer_id" required>
                    <option value="">Select Customer</option>
                    @foreach($customer as $cust)
                    <option value="{{ $cust->id }}" {{ old('customer_id') == $cust->id ? 'selected' : '' }}>{{ $cust->name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Invoice Number</label>
                  <input type="text" class="form-control" placeholder="Invoice Number" id="invoice_no" name="invoice_no" required value="{{ old('invoice_no') }}" />
                </div>
              </div>
            </div>

            <!-- Row 2: DR / CR Amount -->
            <div class="row form-row">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">DR Amount</label>
                  <input type="number" class="form-control" placeholder="Debit Amount" id="dr_amount" name="dr_amount" step="0.01" min="0" value="{{ old('dr_amount', '0.00') }}" />
                </div>
              </div>

              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">CR Amount</label>
                  <input type="number" class="form-control" placeholder="Credit Amount" id="cr_amount" name="cr_amount" step="0.01" min="0" value="{{ old('cr_amount', '0.00') }}" />
                </div>
              </div>
            </div>

            <input type="hidden" id="balance_amount" name="balance_amount" readonly />

            <!-- Submit Button -->
            <div class="row mt-4">
              <div class="col-md-12 submitbutton text-lefy">
                <button type="submit" class="btn btn-primary mb-2 submit">
                  Submit <i class="fas fa-save ml-2"></i>
                </button>
                <a href="{{ route('other-invoice.index') }}" class="btn btn-light mb-2 ml-2">
                  Cancel
                </a>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

@endsection

@section('script')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

<script>
  $(document).ready(function() {
    // Initialize select2 for customer dropdown
    $('.searchable-dropdown').select2({
      placeholder: "Select a customer",
      allowClear: true
    });

    // Calculate and display balance amount
    function calculateBalance() {
      var dr = parseFloat($('#dr_amount').val()) || 0;
      var cr = parseFloat($('#cr_amount').val()) || 0;
      var balance = dr - cr;
      $('#balance_amount').val(balance.toFixed(2));
    }

    $('#dr_amount, #cr_amount').on('input', calculateBalance);
    calculateBalance();

    // Client-side validation before submit
    $('#invoiceForm').on('submit', function(e) {
      var dr = parseFloat($('#dr_amount').val()) || 0;
      var cr = parseFloat($('#cr_amount').val()) || 0;

      if (dr < 0 || cr < 0) {
        e.preventDefault();
        Swal.fire({
          icon: 'error',
          title: 'Invalid Amount',
          text: 'Amounts cannot be negative.'
        });
        return false;
      }

      if (dr <= 0 && cr <= 0) {
        e.preventDefault();
        Swal.fire({
          icon: 'error',
          title: 'Invalid Amount',
          text: 'Please enter a DR amount or CR amount greater than 0.'
        });
        return false;
      }
    });

    // Auto-close modal after successful upload / show flash messages
    @if(session('success'))
      $('#uploadModal').modal('hide');
      toastr.success('{{ session('success') }}');
    @endif

    @if(session('error'))
      toastr.error('{{ session('error') }}');
    @endif

    // Show chosen filename (if a custom-file-label is used elsewhere in the layout)
    $('input[type="file"]').on('change', function(e) {
      var fileName = e.target.files.length ? e.target.files[0].name : '';
      $(this).next('.custom-file-label').html(fileName);
    });

    // Duplicate invoice number check (mirrors the customer duplicate-name check)
    $('#invoice_no').on('blur', function() {
      var invoiceNo = $(this).val();
      if (invoiceNo.trim() === '') return;

      $.ajax({
        url: "{{ route('other-invoice.checkDuplicateInvoiceNo') }}",
        type: 'POST',
        data: {
          _token: "{{ csrf_token() }}",
          invoice_no: invoiceNo
        },
        success: function(response) {
          if (response.exists) {
            Swal.fire({
              icon: 'warning',
              title: 'Duplicate Invoice Number',
              text: 'This invoice number already exists' + (response.by ? ' (' + response.by + ')' : '') + '. Please use a different one.'
            });
            $('#invoice_no').val('').focus();
          }
        }
      });
    });
  });
</script>
@endsection
