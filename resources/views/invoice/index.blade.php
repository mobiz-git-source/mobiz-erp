@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Invoice</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                        
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
{{-- BLADE_CONSOLIDATION_FIX: the From/To Date filter was removed - this
     page now lists every confirmed invoice, and DataTables' own built-in
     search box (top-right by default) is used to find a specific invoice,
     same as the search already wired server-side to invoice no, date,
     type, customer/employee name and user name below. --}}

                  <p class="card-description">

                  </p>
                  {{-- BLADE_CONSOLIDATION_FIX: table/page kept at full
                       width, and the Name column given a fixed width with
                       an ellipsis for long names instead of stretching the
                       whole table. --}}
                  <style>
                      #value-table { width: 100% !important; }
                      #value-table td.col-name,
                      #value-table th.col-name {
                          max-width: 160px;
                          width: 160px;
                          overflow: hidden;
                          text-overflow: ellipsis;
                          white-space: nowrap;
                      }
                  </style>
                  <div class="table-responsive" style="width: 100%;">

                    <table class="table table-hover" id="value-table" style="width: 100%;">
                      <thead>
                        <tr>
                          <th>Invoice no</th>
                          <th>Type</th>
                          <th>Date</th>
                          {{-- BLADE_CONSOLIDATION_FIX: merged customer/employee
                               display column - shows the customer name for a
                               normal sale or the employee name for a "Sale to
                               Employee" POS invoice, same pattern as the
                               "Van / SO Ref" column in cancel.blade.php. Van
                               and Customer Code columns both removed (not used). --}}
                          <th class="col-name">Name </th>
                           <th>User</th>

                           <th class="text-right">Total</th>
                           <th class="text-right">Discount</th>
                           <th class="text-right">Round off</th>
                           <th class="text-right">Total Tax</th>
                           <th class="text-right">Grand Total</th>

                           <th>Status</th>
                           <th>Action</th>
                        </tr>
                      </thead>
                     <tbody>
                        {{-- AJAX_PAGINATION_FIX: rows are now rendered by the DataTable's
                             AJAX source (see script below) instead of server-side here. --}}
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
    $(document).ready(function () {
        // AJAX_PAGINATION_FIX: server-side DataTable, same pattern as
        // cancel.blade.php - fixes the breaking/slow load by only ever
        // fetching one page's worth of rows instead of the whole date range.
        var table = $('#value-table').DataTable({
            processing: true,
            serverSide: true,
            searchDelay: 500,   // (2026-12-12) one search after typing stops, not one per key
            ajax: {
                url: "{{ url('invoice-list') }}",
                type: 'GET',
                error: function (xhr) {
                    console.log('DataTable error:', xhr);
                    alert('Error loading data. Please try again.');
                }
            },
            columns: [
                { data: 'invoice_no', render: function (data, type, row) {
                    if (type !== 'display' || !data || !row.view_url) return data || '';
                    return '<a href="' + row.view_url + '" target="_blank" title="Open the invoice (view / print)" style="font-weight:700;color:#4f46e5">' + $('<div>').text(data).html() + '</a>';
                } },
                // BLADE_CONSOLIDATION_FIX: invoice type (VAN/SO/POS).
                { data: 'bill_type', orderable: false, render: function (data) { return data || ''; } },
                { data: 'in_date', render: function (data) { return data || ''; } },
                // BLADE_CONSOLIDATION_FIX: merged Name column - customer
                // name for a normal sale, employee name for a "Sale to
                // Employee" POS invoice.
                {
                    data: null,
                    className: 'col-name',
                    orderable: false,
                    render: function (data, type, row) {
                        var name = row.customer_name || row.employee_name || '';
                        return '<span title="' + name.replace(/"/g, '&quot;') + '">' + name + '</span>';
                    }
                },
                { data: 'user_name', render: function (data) { return data || ''; } },
                { data: 'total', className: 'text-right' },
                { data: 'discount', className: 'text-right' },
                { data: 'round_off', className: 'text-right' },
                { data: 'total_tax', className: 'text-right' },
                { data: 'grand_total', className: 'text-right' },
                {
                    data: 'status',
                    render: function (data) {
                        return data == 0
                            ? '<label class="badge badge-danger">Cancelled</label>'
                            : '<label class="badge badge-success">Confirm</label>';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    render: function (data, type, row) {
                        return `<a class="btn btn-minier btn-warning btn-edit" href="${row.edit_url}">Edit</a>`;
                    }
                }
            ],
            order: [[0, 'desc']]
        });
    });
</script>
@endsection
