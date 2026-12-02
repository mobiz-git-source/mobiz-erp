@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Production Cancel</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    {{-- Success/warning shown here after non-AJAX fallback --}}
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="cancel-table" style="width:100%">
                            <thead class="thead-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Production No</th>
                                    <th>Date</th>
                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Shift</th>
                                    <th>Batch No</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

{{-- Confirm Cancel Modal --}}
<div class="modal fade" id="cancelModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Confirm Cancel</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                {{-- Error shown here when AJAX cancel fails --}}
                <div id="cancelError" class="alert alert-danger" style="display:none;"></div>

                <div id="cancelDetails">
                    <p>Are you sure you want to cancel this production? This will automatically recalculate all downstream COGS.</p>
                    <table class="table table-sm table-borderless">
                        <tr><td class="font-weight-bold">Production No</td><td id="modal-invoice"></td></tr>
                        <tr><td class="font-weight-bold">Product</td><td id="modal-product"></td></tr>
                        <tr><td class="font-weight-bold">Quantity</td><td id="modal-qty"></td></tr>
                    </table>
                </div>
            </div>
            <div class="modal-footer" id="cancelFooter">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">No, Keep It</button>
                <button type="button" class="btn btn-danger" id="confirmCancelBtn">
                    <i class="fas fa-times"></i> Yes, Cancel
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function initCancelTable() {
    function tryInit() {
        if (typeof $ === 'undefined' || typeof $.fn.DataTable === 'undefined') {
            setTimeout(tryInit, 150); return;
        }

        var table = $('#cancel-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route("production.cancel.data") }}',
                type: 'GET',
                error: function (xhr) { console.error('AJAX error:', xhr.status, xhr.responseText); }
            },
            columns: [
                { data: 0, orderable: false, width: '40px' },
                { data: 1, width: '100px' },
                { data: 2, width: '90px' },
                { data: 3 },
                { data: 4, width: '90px' },
                { data: 5, width: '80px' },
                { data: 6, width: '100px' },
                { data: 7, width: '100px', orderable: false }
            ],
          
            order: [[1, 'desc']],
            dom: 'lfrtip',
            language: {
                search: '',
                searchPlaceholder: 'Search production no, product, batch...',
                processing: 'Loading...',
                zeroRecords: 'No confirmed productions found'
            }
        });

        // Open modal — populate from data attributes
        $('#cancel-table').on('click', '.btn-cancel', function () {
            var id      = $(this).data('id');
            var invoice = $(this).data('invoice');
            var product = $(this).data('product');
            var qty     = $(this).data('qty');

            $('#modal-invoice').text(invoice);
            $('#modal-product').text(product);
            $('#modal-qty').text(qty);
            $('#cancelError').hide().text('');
            $('#cancelDetails').show();
            $('#cancelFooter').show();
            $('#confirmCancelBtn').prop('disabled', false)
                .html('<i class="fas fa-times"></i> Yes, Cancel');
            $('#confirmCancelBtn').data('id', id).data('invoice', invoice);

            $('#cancelModal').modal('show');
        });

        // AJAX cancel
        $('#confirmCancelBtn').on('click', function () {
            var id      = $(this).data('id');
            var invoice = $(this).data('invoice');

            $(this).prop('disabled', true)
                   .html('<i class="fas fa-spinner fa-spin"></i> Cancelling...');

            $.ajax({
                url: '/production/cancel/' + id,
                type: 'POST',
                dataType: 'json',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                success: function (response) {
                    $('#cancelModal').modal('hide');
                    // Show success at top of page and refresh table
                    $('.card-body').prepend(
                        '<div class="alert alert-success alert-dismissible fade show">' +
                        response.message +
                        '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>'
                    );
                    table.ajax.reload();
                },
                error: function (xhr) {
                    var msg = 'An error occurred.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    // Show error INSIDE the modal — user sees it immediately
                    $('#cancelError').text(msg).show();
                    $('#confirmCancelBtn').prop('disabled', false)
                        .html('<i class="fas fa-times"></i> Yes, Cancel');
                }
            });
        });
    }

    document.readyState === 'loading'
        ? document.addEventListener('DOMContentLoaded', tryInit)
        : tryInit();
})();
</script>
@endsection
