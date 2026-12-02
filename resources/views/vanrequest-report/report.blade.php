@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Van Stock Request Report</h1></div><div class="mz-right"><a class="mz-hb" href="{{ route('vanstock-movement-report') }}"><i class="mdi mdi-table-large"></i> All items for a month</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                         <form class="form-sample" id="filterForm">
                          {{csrf_field()}}
                    @php
                        // Shared so every field renders at the exact same
                        // height/padding/border, regardless of the theme's
                        // own .form-control defaults (col-md-* grid classes
                        // don't size correctly on this page either, so this
                        // avoids relying on them at all).
                        $ctrlStyle = 'width:100%; box-sizing:border-box; height:38px; padding:6px 12px; border:1px solid #ced4da; border-radius:4px; font-size:14px; line-height:1.4;';
                    @endphp
                    <div style="display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end; margin-bottom:8px;">
                        <div style="width:240px; flex-shrink:0;">
                            <select name="van_id" id="van_id" style="{{ $ctrlStyle }}">
                            <option value="0">Select Van</option>
                            @foreach($van as $va)
                              <option value="{{$va->id}}" {{ $van_id == $va->id ? 'selected' : '' }}>{{$va->name}}</option>
                            @endforeach
                            </select>
                        </div>
                        <div style="width:200px; flex-shrink:0;">
                            <input type="date" name="from_date" id="from_date" style="{{ $ctrlStyle }}" value="{{ $from_date ?? '' }}">
                        </div>
                        <div style="width:200px; flex-shrink:0;">
                            <input type="date" name="to_date" id="to_date" style="{{ $ctrlStyle }}" value="{{ $to_date ?? '' }}">
                        </div>
                        <div style="flex-shrink:0;">
                            <button type="button" class="btn btn-primary" id="filterBtn" style="height:38px;">Get</button>
                            <button type="button" class="btn btn-primary" id="myexel" style="height:38px;" onclick="exportTableToExcel('value-table', 'Van Request Report')">
                                <i class="fa fa-file-excel-o"></i>
                            </button>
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
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>Request No </th>
                          <th>Date</th>
                          <th>User</th>
                          <th>Van</th>
                          <th>Status</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <!-- Data will be loaded via AJAX -->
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
$(document).ready(function() {
    var table;
    
    // Initialize DataTable with server-side processing
    function initializeDataTable() {
        table = $('#value-table').DataTable({
            processing: true,
            serverSide: true,
          
            ajax: {
                url: "{{ url('vanstock-request-report') }}",
                type: 'GET',
                data: function(d) {
                    d.van_id = $('#van_id').val();
                    d.from_date = $('#from_date').val();
                    d.to_date = $('#to_date').val();
                    d._token = "{{ csrf_token() }}";
                },
                dataSrc: function(json) {
                    return json.data;
                },
                error: function(xhr, error, thrown) {
                    console.log('DataTable error:', xhr);
                    alert('Error loading data. Please try again.');
                }
            },
            columns: [
                { data: 'invoice_no' },
                { data: 'in_date' },
                { data: 'user_name' },
                { data: 'van_name' },
                { 
                    data: 'status',
                    orderable: false
                },
                { 
                    data: 'action',
                    orderable: false
                }
            ],
            order: [[0, 'desc']]
        });
    }
    
    // Filter button click
    $('#filterBtn').on('click', function() {
        const fromDate = new Date($('#from_date').val());
        const toDate = new Date($('#to_date').val());
        
        if ($('#from_date').val() && $('#to_date').val() && fromDate > toDate) {
            alert('From Date cannot be greater than To Date');
            return false;
        }
        
        table.ajax.reload();
    });
    
    // Enter key support
    $('#filterForm input, #filterForm select').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $('#filterBtn').click();
        }
    });
    
    // Initialize DataTable
    initializeDataTable();
});

function exportTableToExcel(tableID, reportName) {
    let table = document.getElementById(tableID);
    let clonedTable = table.cloneNode(true);
    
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
    
    let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });
    XLSX.writeFile(workbook, `${reportName}.xlsx`);
}
</script>
@endsection
