@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Quotations awaiting internal approval</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('quotations.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          <!-- @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif -->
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
           @if ($errors->any())
            <div class="alert alert-danger">
              <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
          @endif

          @if (session('error'))
            <div class="alert alert-danger">
              <strong>Error:</strong> {{ session('error') }}
            </div>
          @endif


          <div class="table-responsive">
            <table class="table ">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Quotation No</th>
                  <th>Customer</th>
                  <th>Contact Person</th>
                  <th>Trademark</th>
                  <th>Valid Until</th>
                  <th style="text-align:right">Total Amount</th>
                   <th>Customer Status</th>

                  <th>Status</th>
                    <th>Created By</th> 
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($quotations as $key => $q)
                  <tr>
                    <td>{{ $key + 1 }}</td>
                    <td>{{ $q->quotation_no }}</td>
                    <td>{{ $q->customer->name ?? '' }}</td>
                    <td>{{ $q->contactPerson->name ?? '' }}</td>
                    <td>
    @php
        $trademarks = $q->details->pluck('trademark.trademark')->filter()->unique();
    @endphp

    @if($trademarks->count())
        @foreach($trademarks as $tm)
            {{ $tm }}<br>
        @endforeach
    @else
        -
    @endif
</td>
                    <td>{{ $q->valid_until }}</td>
                   <td style="text-align:right">
  {{ number_format(
      $q->details->sum(fn($d) => $d->activities->sum('total_amount')),
      $currencyDecimals ?? 2
  ) }}
</td>
<td>{{ $q->customer_status }}</td>
                    <td>{{ str_replace(' - internal', '', $q->status) }}</td>
                    <td>{{ $q->user->name ?? '' }}</td>
                   
                       <td>
                      
                     

@if($q->customer_status != 'Approved')
    <a href="{{ route('quotations.edit', $q->id) }}" class="btn btn-sm btn-warning">Edit</a>
@endif                      <!-- <form action="{{ route('quotations.destroy', $q->id) }}" method="POST" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this quotation?')">Delete</button>
                      </form> -->
                      <!-- <a href="{{ route('quotations.proposal.pdf', $q->id) }}" class="btn btn-sm btn-primary" target="_blank">
                        Print
                     </a>
                    <a href="{{ route('quotations.print', $q->id) }}" 
   class="btn btn-sm btn-success proforma-btn"
   data-id="{{ $q->id }}"
   target="_blank">
    <i class="fa fa-file-invoice"></i> Proforma
</a> -->

<a href="{{ route('quotations.audit.logs', $q->id) }}" class="btn btn-info btn-sm">
    Audit Logs
</a>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" class="text-center">No quotations found</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <!-- Group Selection Modal -->
<div class="modal fade" id="groupSelectionModal" tabindex="-1" role="dialog" aria-labelledby="groupSelectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="groupSelectionModalLabel">Select Groups for Proforma Invoice</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="groupSelectionForm" method="GET" target="_blank">
                <div class="modal-body">
                    <!-- <div class="alert alert-info">
                        <i class="mdi mdi-information"></i> 
                        Select the groups you want to include in the proforma invoice. Only products from selected groups will be displayed.
                    </div> -->
                    
                    <div id="groups-container" class="row">
                        <!-- Groups will be loaded here via AJAX -->
                        <div class="col-12 text-center">
                            <div class="spinner-border text-primary" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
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
    // Get the correct base URL - use Laravel's URL generator
    const baseUrl = '{{ url('/') }}';
    
    // Handle Proforma button click
    $('.proforma-btn').on('click', function(e) {
        e.preventDefault();
        const quotationId = $(this).data('id');
        const proformaUrl = $(this).attr('href');
        
        // Store the URL for form submission
        $('#groupSelectionForm').attr('action', proformaUrl);
        
        // Load groups for this quotation
        loadQuotationGroups(quotationId);
        
        // Show modal
        $('#groupSelectionModal').modal('show');
    });
    
    // Function to load groups for the quotation
    function loadQuotationGroups(quotationId) {
        $('#groups-container').html('<div class="col-12 text-center"><div class="spinner-border text-primary" role="status"><span class="sr-only">Loading...</span></div></div>');
        
        // Use Laravel's named route with the ID parameter
        const url = '{{ route("quotations.groups", ["id" => ":id"]) }}'.replace(':id', quotationId);
        
        console.log('Loading groups from URL:', url); // For debugging
        
        $.ajax({
            url: url,
            method: 'GET',
            dataType: 'json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                console.log('Response:', response); // For debugging
                
                if (response.groups && response.groups.length > 0) {
                    let html = '';
                    response.groups.forEach(function(group) {
                        html += `
                           <div class="col-md-12 mb-0">
                                <div class="card">
                                    <div class="card-body p-2">
                                        <div class="form-check">
                                            <input class="form-check-input group-checkbox" 
                                                   type="checkbox" 
                                                   name="groups[]" 
                                                   value="${group.id}" 
                                                   id="group-${group.id}"
                                                   ${group.has_products ? '' : 'disabled'}>
                                            <label class="form-check-label" for="group-${group.id}">
                                                <strong>${group.name}</strong>
                                                ${group.has_products ? '' : '<span class="badge badge-secondary ml-2">No Products</span>'}
                                            </label>
                                        </div>
                                       
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    
                    html += `
                        <div class="col-12 mt-3">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllGroups()">Select All</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAllGroups()">Deselect All</button>
                            </div>
                        </div>
                    `;
                    
                    $('#groups-container').html(html);
                } else {
                    $('#groups-container').html('<div class="col-12"><div class="alert alert-warning">No groups found for this quotation.</div></div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                console.error('Status:', status);
                console.error('Response:', xhr.responseText);
                
                let errorMessage = 'Error loading groups. Please try again.';
                
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMessage = xhr.responseJSON.error;
                } else if (xhr.status === 404) {
                    errorMessage = 'Route not found. Please check if the URL is correct: ' + url;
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
    
    // Add selected groups to URL
    let action = $(this).attr('action');
    const selectedGroups = $('.group-checkbox:checked').map(function() {
        return $(this).val();
    }).get();
    
    // Option 1: Use comma-separated string (works with your fixed controller)
    if (action.indexOf('?') === -1) {
        action += '?groups=' + selectedGroups.join(',');
    } else {
        action += '&groups=' + selectedGroups.join(',');
    }
    
    // Option 2: Use array format (alternative - uncomment if needed)
    // let params = new URLSearchParams();
    // selectedGroups.forEach(group => params.append('groups[]', group));
    // action = action.split('?')[0] + '?' + params.toString();
    
    $(this).attr('action', action);
    
    // Modal will close automatically as form submits to new tab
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



