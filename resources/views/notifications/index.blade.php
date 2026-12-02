@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Notifications</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

<div class="row">
    <div class="col-6">
        
        <p class="card-description">Total unread: <span class="badge badge-danger">{{ $unreadCount }}</span></p>
    </div>
    <div class="col-6 text-right">
        <!-- Filter Form -->
        <form method="GET" action="{{ route('notification.index') }}" class="form-inline justify-content-end">
            <select name="type" class="form-control mr-2" onchange="this.form.submit()">
                <option value="">All Types</option>
                @foreach($notificationTypes as $type)
                    <option value="{{ $type }}" {{ request('type') == $type ? 'selected' : '' }}>
                        {{ ucfirst($type) }}
                    </option>
                @endforeach
            </select>
            
            <select name="status" class="form-control mr-2" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="read" {{ request('status') == 'read' ? 'selected' : '' }}>Read</option>
                <option value="unread" {{ request('status') == 'unread' ? 'selected' : '' }}>Unread</option>
            </select>
            
            @if(request('type') || request('status'))
                <a href="{{ route('notification.index') }}" class="btn btn-secondary">Clear Filters</a>
            @endif
        </form>
    </div>
</div>

@if($message = Session::get('success'))
<div class="alert alert-success">{{ $message }}</div>
@endif

<div class="table-responsive">
<table class="table table-hover" id="value-table">
<thead>
<tr>
    <th width="1%">No</th>
    <th width="15%">Title</th>
    <th width="5%">Priority</th>
    <th width="35%">Message</th>
    <th width="10%">Image</th>
    <th width="10%">Is Read</th>
    <th width="15%">Created By</th>
    <!-- <th width="10%">Actions</th> -->
</tr>
</thead>
<tbody>
@forelse($notifications as $key => $n)
<tr class="{{ !$n['is_read'] ? 'font-weight-bold bg-light' : '' }}">
    <td>{{ $key+1 }}</td>
    <td>
        {{ $n['title'] }}
       
        @if($n['source'] == 'hr_notification')
            <span class="badge badge-primary">HR</span>
        @endif
    </td>
    <td>
          @if(isset($n['priority']) && $n['priority'])
            <span class="badge badge-{{ $n['priority'] == 'Urgent' ? 'danger' : ($n['priority'] == 'Important' ? 'warning' : 'info') }}">
                {{ $n['priority'] }}
            </span>
             @else
                        <span class="badge badge-primary">Normal</span>
        @endif
    </td>
 <td>
    <span 
        data-toggle="tooltip" 
        data-placement="top" 
        title="{{ $n['full_message'] }}"
        style="cursor: pointer;"
    >
        {{ \Illuminate\Support\Str::limit($n['full_message'], 80) }}
    </span>
</td>
    <td class="text-center">
        @if($n['has_image'])
            <a href="#" class="view-image" data-image="{{ $n['attachment_path'] }}" data-title="{{ $n['title'] }}">
                <img src="{{ $n['attachment_path'] }}" 
                     alt="Attachment" 
                     style="width: 40px; height: 40px; object-fit: cover; border-radius: 5px;"
                     class="img-thumbnail">
            </a>
        @else
            <span class="text-muted">No image</span>
        @endif
    </td>
    <td>
        @if($n['is_read'] == 1 || $n['is_read'] == true)
            <span class="badge badge-success">Read</span>
        @else
            <span class="badge badge-danger">Unread</span>
        @endif
    </td>
    <td>{{ $n['user'] }}</td>
    <!-- <td>
        @if(!$n['is_read'])
            <button class="btn btn-sm btn-primary mark-read" data-id="{{ $n['id'] }}" data-source="{{ $n['source'] }}">
                Mark as Read
            </button>
        @endif
    </td> -->
</tr>
@empty
<tr>
    <td colspan="7" class="text-center">No notifications found</td>
</tr>
@endforelse
</tbody>
</table>
</div>

</div>
</div>
</div>
</div>
</div>

<!-- Modal for viewing full message -->
<div class="modal fade" id="messageModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="messageModalTitle"></h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="messageModalBody">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal for viewing image -->
<div class="modal fade" id="imageModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imageModalTitle"></h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center" id="imageModalBody">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
$(function(){ 
    $('#value-table').DataTable({
        "order": [[0, "desc"]],
        
    }); 
    $('[data-toggle="tooltip"]').tooltip();
    // View full message
    $('.view-full-message').click(function(e) {
        e.preventDefault();
        var message = $(this).data('message');
        var title = $(this).data('title');
        $('#messageModalTitle').text(title);
        $('#messageModalBody').html('<p>' + message + '</p>');
        $('#messageModal').modal('show');
    });
    
    // View image
    $('.view-image').click(function(e) {
        e.preventDefault();
        var imageUrl = $(this).data('image');
        var title = $(this).data('title');
        $('#imageModalTitle').text(title);
        $('#imageModalBody').html('<img src="' + imageUrl + '" class="img-fluid" alt="Notification Image">');
        $('#imageModal').modal('show');
    });
    
    // Mark notification as read via AJAX
    $('.mark-read').click(function() {
        var button = $(this);
        var notificationId = button.data('id');
        var source = button.data('source');
        
        // Disable button to prevent double submission
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...');
        
        console.log('Marking as read:', {id: notificationId, source: source});
        
        $.ajax({
            url: '{{ url("notifications/mark-read") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                id: notificationId,
                source: source
            },
            dataType: 'json',
            success: function(response) {
                console.log('Success response:', response);
                
                if(response.success) {
                    // Update the row styling
                    var row = button.closest('tr');
                    row.removeClass('font-weight-bold bg-light');
                    
                    // Update the status badge
                    var statusBadge = row.find('td:eq(4) .badge');
                    statusBadge.removeClass('badge-danger').addClass('badge-success').text('Read');
                    
                    // Remove the mark as read button
                    button.remove();
                    
                    // Update the unread count in the header
                    $('.card-description .badge-danger').text(response.unread_count);
                    
                    // Show success message
                    if(typeof toastr !== 'undefined') {
                        toastr.success(response.message);
                    } else {
                        alert(response.message);
                    }
                } else {
                    if(typeof toastr !== 'undefined') {
                        toastr.error(response.message);
                    } else {
                        alert('Error: ' + response.message);
                    }
                    button.prop('disabled', false).text('Mark as Read');
                }
            },
            error: function(xhr) {
                console.error('AJAX Error Details:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    responseJSON: xhr.responseJSON
                });
                
                let errorMessage = 'An error occurred. Please try again.';
                
                if (xhr.status === 404) {
                    errorMessage = 'Route not found. Please check the URL.';
                } else if (xhr.status === 419) {
                    errorMessage = 'Session expired. Please refresh the page.';
                } else if (xhr.status === 422) {
                    errorMessage = 'Validation failed. Please check the data.';
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                
                alert(errorMessage);
                button.prop('disabled', false).text('Mark as Read');
            }
        });
    });
});
</script>
@endsection