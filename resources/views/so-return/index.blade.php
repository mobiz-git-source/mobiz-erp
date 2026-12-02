@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    /* Keep every column, incl. Action, inside the card: long customer names
       wrap instead of pushing the buttons off the right edge. */
    #value-table th, #value-table td { white-space: nowrap; vertical-align: middle; padding-left: 8px; padding-right: 8px; }
    #value-table td.cust { white-space: normal; min-width: 180px; }
    #value-table td.num, #value-table th.num { text-align: right; }
    #value-table td.actions { white-space: nowrap; }
    #value-table td.actions .btn { padding: 3px 8px; font-size: 11px; margin: 1px 0; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>SO Return</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('so-return/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                        
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive" style="width:100%;">
              
                    <table class="table table-hover" id="value-table" style="width:100%">
                    <thead>
    <tr>
        <th>Return No</th>
        <th>Date</th>
        <!-- <th>Customer code</th> -->
        <th>Name</th>
        <th>User</th>
        <th class="num">Total</th>
        <th class="num">Discount</th>
        <th class="num">Vat</th>
        <th class="num">Round off</th>
        <th class="num">Grand Total</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
</thead>
<tbody>
@if(count($results))
    @foreach($results as $key=>$res)
    <tr id="{{$res->id}}">
        <td class="name">{{$res->invoice_no}}</td>
        <td class="name" data-order="{{ $res->in_date }}">{{ sys_date($res->in_date) }}</td>
        <td class="name cust">@foreach($res->customer as $cust){{$cust->name}} @endforeach</td>
        <td class="name">@foreach($res->user as $user){{$user->name}} @endforeach</td>
        <td class="name num" data-order="{{ (float) $res->total }}">{{ number_format((float) $res->total, $currencyDecimals ?? 2) }}</td>
        <td class="name num" data-order="{{ (float) $res->discount }}">{{ number_format((float) $res->discount, $currencyDecimals ?? 2) }}</td>
        <td class="name num" data-order="{{ (float) $res->total_tax }}">{{ number_format((float) $res->total_tax, $currencyDecimals ?? 2) }}</td>
        <td class="name num" data-order="{{ (float) $res->round_off }}">{{ number_format((float) $res->round_off, $currencyDecimals ?? 2) }}</td>
        <td class="name num" data-order="{{ (float) $res->grand_total }}">{{ number_format((float) $res->grand_total, $currencyDecimals ?? 2) }}</td>
        <td class="name">
            @if($res->status == 1)
                <span class="badge badge-warning">Draft</span>
            @elseif($res->status == 2)
                <span class="badge badge-success">Confirmed</span>
            @else
                <span class="badge badge-danger">Cancelled</span>
            @endif
        </td>
        <td class="actions">
            <a href="{{ route('so-return.view', $res->id) }}" class="btn btn-info btn-sm">View</a>
            @if($res->status == 1)
                <a href="{{ route('so-return.edit', $res->id) }}" class="btn btn-warning btn-sm">Edit</a>
            @endif
            <a href="{{ route('soreturn.print', $res->id) }}" class="btn btn-info btn-sm" target="_blank" rel="noopener">Print</a>
            @if($res->status == 1)
                <a href="{{ route('soreturn.cancel', $res->id) }}" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to cancel this sales order return?')">Cancel</a>
            @endif
        @if($res->status == 0)
             <button 
        class="btn btn-secondary btn-sm loggle-btn"
        data-id="{{ $res->id }}"
        data-invoice="{{ $res->invoice_no }}"
        data-source="so_return">
        Audit Log
       </button>
     @endif
        </td>
    </tr>
    @endforeach
@endif
</tbody>
                    </table>
                    

                  </div>
                </div>
              </div>
            </div>
            </div>
            </div>
            <!-- Audit Log Modal -->
<div class="modal fade" id="auditLogModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Audit Log</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>User</th>
                                <th>Reference No</th>
                                <th>Remarks</th>
                                <th>Internal Remarks</th>
                                 <th>Cancelled On</th>
                            </tr>
                        </thead>
                        <tbody id="auditLogBody">
                            <tr>
                                <td colspan="7" class="text-center">Click Audit Log</td>
                            </tr>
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

    $('#value-table').DataTable({
        order: [[0, 'desc']],
        autoWidth: false,   // keep the table at 100% instead of DataTables' computed fixed width
        // empty list: DataTables shows this itself (a colspan row in tbody
        // breaks DataTables' column count)
        language: { emptyTable: 'Sorry, No Records found!' }
    });

    // ✅ AUDIT LOG CLICK
    $(document).on('click', '.loggle-btn', function () {

        let id = $(this).data('id');
        let invoice = $(this).data('invoice');

        $('#auditLogModal').modal('show');
        $('.modal-title').text('Audit Log - ' + invoice);

        $('#auditLogBody').html(`
            <tr>
                <td colspan="7" class="text-center">
                    Loading...
                </td>
            </tr>
        `);

        $.ajax({
          url: "{{ url('so-return/audit-log') }}/" + id,
            type: 'GET',
            success: function (res) {

                if (res.success && res.logs.length > 0) {
                    let rows = '';

                    res.logs.forEach(log => {
                        rows += `
                            <tr>
                                <td>${log.date ?? ''}</td>
                                <td>${log.time ?? ''}</td>
                                <td>${log.user ?? ''}</td>
                                <td>${log.reference_no ?? ''}</td>
                                <td>${log.remarks ?? ''}</td>
                                <td>${log.internal_remarks ?? ''}</td>
                                 <td>${log.created_at ?? ''}</td>
                            </tr>
                        `;
                    });

                    $('#auditLogBody').html(rows);
                } else {
                    $('#auditLogBody').html(`
                        <tr>
                            <td colspan="7" class="text-center">
                                No logs found
                            </td>
                        </tr>
                    `);
                }
            },
            error: function () {
                $('#auditLogBody').html(`
                    <tr>
                        <td colspan="7" class="text-danger text-center">
                            Error loading logs
                        </td>
                    </tr>
                `);
            }
        });
    });

});
</script>
@endsection
