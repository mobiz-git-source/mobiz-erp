@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Purchase Return</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('warehouse-purchase-return/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif

                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table" style="table-layout: fixed; width: 100%;">
                      <thead>
                        <tr>
                          <th style="display:none;">ID</th>
                          <th style="width: 7%;">Date</th>
                          <th style="width: 9%;">Purchase No</th>
                          <th style="width: 8%;">Ref No</th>
                          <th style="width: 19%;">Supplier</th>
                          <th style="width: 31%;">Narration</th>
                          <th class="text-end" style="width: 9%; text-align:right;">Total</th>
                          <th style="width: 8%;">Status</th>
                          <th style="width: 9%;">Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        {{-- Rows are loaded server-side via AJAX --}}
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
            </div>
            </div>
            <div class="modal fade" id="auditLogModal" tabindex="-1" role="dialog" aria-labelledby="auditLogModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="auditLogModalLabel">Audit Log</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button> 
      </div>
      <div class="modal-body">
        <div class="table-responsive">
        <table class="table table-bordered table-sm">
          <thead>
            <tr>
              <th>Date</th>
              <th>Time</th>
              <th>User</th>
              <th>Program</th>
              <th>Reference No</th>
              <th>Remarks</th>
              <th>Internal Remarks</th>
              <th>Cancelled On</th>
            </tr>
          </thead>
          <tbody id="auditLogBody">
            <tr><td colspan="8" class="text-center">Click on Audit Log to view details</td></tr>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
$(document).ready(function () {

    // ── Column index → DB column map (must match SELECT columns in data()) ──
    // col 0 = id (hidden, sort anchor), col 1 = in_date, col 2 = invoice_no,
    // col 3 = ref_no, col 4 = supplier (relation – not orderable),
    // col 5 = grand_total (not orderable), col 6 = status (not orderable),
    // col 7 = action (not orderable)
    const columnMap = {
        0: 'id',
        1: 'in_date',
        2: 'invoice_no',
        3: 'ref_no'
        // columns 4–7 are not orderable
    };

    // ── Server-side DataTable: gives pagination + search box for free ──
    $('#value-table').DataTable({
        processing : true,
        serverSide : true,
        autoWidth  : false,
        ajax: {
            url  : '{{ url("warehouse-purchase-return/data") }}',
            type : 'GET',
            data : function (d) {
                if (d.order && d.order.length > 0) {
                    const colIdx = d.order[0].column;
                    const dir    = d.order[0].dir;
                    d.order_column = columnMap[colIdx] ?? 'id';
                    d.order_dir    = dir;
                }
                return d;
            }
        },
        columns: [
            { data: 'id',          visible: false },
            { data: 'in_date'    },
            { data: 'invoice_no' },
            { data: 'ref_no'     },
            { data: 'supplier',    orderable: false,
              render: function (data) {
                  // Supplier names were bleeding straight into the
                  // Narration column's space with no truncation at all -
                  // same fix as Narration below: fill the column's actual
                  // width, ellipsis-truncate, full text on hover.
                  const safe = data || '';
                  return '<div class="text-truncate" style="width:100%;" title="' + safe + '">' + safe + '</div>';
              }
            },
            { data: 'narration',   orderable: false,
              render: function (data) {
                  // Fills whatever width the Narration column actually has
                  // (see the th width % and table-layout:fixed above)
                  // instead of a hardcoded pixel cap, so it uses the space
                  // freed up from the other columns. Ellipsis-truncated;
                  // full text still available via the native browser
                  // tooltip on hover (title attribute).
                  const safe = data || '';
                  return '<div class="text-truncate" style="width:100%;" title="' + safe + '">' + safe + '</div>';
              }
            },
            { data: 'grand_total', className: 'text-end', orderable: false,
              createdCell: function (td) { $(td).attr('style', 'text-align:right;'); } },
            { data: 'status',      orderable: false },
            { data: 'action',      orderable: false, searchable: false }
        ],
        order       : [[0, 'desc']],
        lengthMenu  : [[15, 25, 50, -1], [15, 25, 50, 'All']],
        language    : { emptyTable: 'No purchase return records available' }
    });

    // ── Audit Log ────────────────────────────────────────────────────
    $(document).on('click', '.loggle-btn', function (e) {
        e.preventDefault();
        const id      = $(this).data('id');
        const source  = $(this).data('source');
        const invoice = $(this).data('invoice');

        $('#auditLogModalLabel').html('Audit Log - Invoice: ' + invoice);
        $('#auditLogModal').modal('show');
        $('#auditLogBody').html('<tr><td colspan="8" class="text-center">Loading...</td></tr>');

        $.get(`{{ url('purchase-return-get-audit-logs') }}/${id}?source=${source}&invoice=${invoice}`, function (data) {
            if (data.length === 0) {
                $('#auditLogBody').html('<tr><td colspan="8" class="text-center">No logs found.</td></tr>');
            } else {
                let rows = '';
                data.forEach(item => {
                    rows += `<tr>
                                <td>${item.date}</td>
                                <td>${item.time}</td>
                                <td>${item.user_name}</td>
                                <td>${item.program}</td>
                                <td>${item.reference_no}</td>
                                <td>${item.remarks}</td>
                                <td>${item.internal_remarks}</td>
                                 <td>${item.created_at}</td>
                             </tr>`;
                });
                $('#auditLogBody').html(rows);
            }
        }).fail(function(xhr, status, error) {
            console.error('Audit log fetch failed:', error);
            $('#auditLogBody').html('<tr><td colspan="8" class="text-danger text-center">Error loading logs.</td></tr>');
        });
    });
});
</script>
@endsection
