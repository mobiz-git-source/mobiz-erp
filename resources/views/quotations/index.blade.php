@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Quotations</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('quotations.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          {{-- Validation Errors --}}
          @if ($errors->any())
            <div class="alert alert-danger">
              <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
          @endif

          @if (session('success'))
            <div class="alert alert-success">
              {{ session('success') }}
            </div>
          @endif

          @if (session('error'))
            <div class="alert alert-danger">
              <strong>Error:</strong> {{ session('error') }}
            </div>
          @endif

          <div class="table-responsive">
            <table class="table" id="quotations-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Quotation No</th>
                  <th>Customer</th>
                  <th>Contact Person</th>
                   <th>Fast Track</th>
                  <th>Trademark</th>
                  <th>Valid Until</th>
                  <th>Total Amount</th>
                  <th>Customer Status</th>  
                  <th>Internal Status</th> 
                  <th>Created By</th>               
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

          <!-- Group Selection Modal -->
          <div class="modal fade" id="groupSelectionModal" tabindex="-1" role="dialog" aria-labelledby="groupSelectionModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-md" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="groupSelectionModalLabel">Select Groups for Proforma Invoice</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="groupSelectionForm" method="GET" target="_blank">
                        <div class="modal-body">
                            <div id="groups-container" class="row">
                                <div class="col-12 text-center">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="sr-only">Loading...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Generate Proforma</button>
                        </div>
                    </form>
                </div>
            </div>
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
    const baseUrl = '{{ url('/') }}';
    
    // Initialize DataTable
    var table = $('#quotations-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("quotations.datatable") }}',
            type: 'GET',
        },
        columns: [
            { data: 0, name: 'id' },
            { data: 1, name: 'quotation_no' },
            { data: 2, name: 'customer_id' },
            { data: 3, name: 'contact_person_id' },
            { data: 4, name: 'fast_track' },
            { data: 5, name: 'trademark', orderable: false, searchable: false },
            { data: 6, name: 'valid_until' },
            { data: 7, name: 'total_amount', orderable: false, searchable: false },
            { data: 8, name: 'customer_status' },
            { data: 9, name: 'status' },
            { data: 10, name: 'user_id' },
            { data: 11, name: 'actions', orderable: false, searchable: false },
        ],
        order: [[0, 'desc']],
       
        language: {
            processing: '<i class="fas fa-spinner fa-spin"></i> Loading...',
            emptyTable: 'No quotations found',
            zeroRecords: 'No matching quotations found',
        },
        drawCallback: function() {
            // Rebind proforma button events after each draw
            $('.proforma-btn').on('click', function(e) {
                e.preventDefault();
                const quotationId = $(this).data('id');
                const proformaUrl = $(this).attr('href');
                
                $('#groupSelectionForm').attr('action', proformaUrl);
                loadQuotationGroups(quotationId);
                $('#groupSelectionModal').modal('show');
            });
        }
    });
    
    // Function to load groups for the quotation
    function loadQuotationGroups(quotationId) {
        $('#groups-container').html('<div class="col-12 text-center"><div class="spinner-border text-primary" role="status"><span class="sr-only">Loading...</span></div></div>');
        
        const url = '{{ route("quotations.groups", ["id" => ":id"]) }}'.replace(':id', quotationId);
        
        $.ajax({
            url: url,
            method: 'GET',
            dataType: 'json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                if (response.jobs && response.jobs.length > 0) {
                    let html = '';
                    
                    response.jobs.forEach(function(job, index) {
                        html += `
                            <div class="col-12 mb-3">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white p-2">
                                        <strong>
                                            Trademark: ${job.trademark || '-'} |
                                            Class: ${job.class || '-'} |
                                            Country: ${job.country || '-'}
                                        </strong>
                                    </div>
                                    <div class="card-body p-2">
                                        <div class="row">
                        `;
                        
                        Object.values(job.groups).forEach(function(group) {
                            html += `
                                <div class="col-md-12 mb-1">
                                    <div class="form-check">
                                        <input class="form-check-input group-checkbox"
                                               type="checkbox"
                                               name="groups[]"
                                               value="${job.job_id}-${group.id}"
                                               ${group.has_products ? '' : 'disabled'}>
                                        <label class="form-check-label">
                                            ${group.name}
                                            ${group.has_products ? '' : '<span class="badge badge-secondary ml-2">No Products</span>'}
                                        </label>
                                    </div>
                                </div>
                            `;
                        });
                        
                        html += `
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    
                    html += `
                        <div class="col-12 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllGroups()">Select All</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAllGroups()">Deselect All</button>
                        </div>
                    `;
                    
                    $('#groups-container').html(html);
                } else {
                    $('#groups-container').html('<div class="alert alert-warning">No jobs found.</div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                let errorMessage = 'Error loading groups. Please try again.';
                
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMessage = xhr.responseJSON.error;
                } else if (xhr.status === 404) {
                    errorMessage = 'Route not found. Please check the URL.';
                } else if (xhr.status === 500) {
                    errorMessage = 'Server error. Please check the logs.';
                }
                
                $('#groups-container').html('<div class="col-12"><div class="alert alert-danger">' + errorMessage + '</div></div>');
            }
        });
    }
    
    // Handle form submission
    $('#groupSelectionForm').on('submit', function(e) {
        const checkedGroups = $('.group-checkbox:checked').length;
        
        if (checkedGroups === 0) {
            e.preventDefault();
            alert('Please select at least one group.');
            return false;
        }
        
        let action = $(this).attr('action');
        const selectedGroups = $('.group-checkbox:checked').map(function() {
            return $(this).val();
        }).get();
        
        if (action.indexOf('?') === -1) {
            action += '?groups=' + selectedGroups.join(',');
        } else {
            action += '&groups=' + selectedGroups.join(',');
        }
        
        $(this).attr('action', action);
    });
}); 

// Global functions for select/deselect all
function selectAllGroups() {
    $('.group-checkbox:not(:disabled)').prop('checked', true);
}

function deselectAllGroups() {
    $('.group-checkbox').prop('checked', false);
}
</script>
@endsection