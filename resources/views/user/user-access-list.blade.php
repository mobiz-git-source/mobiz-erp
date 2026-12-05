@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>User Access</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12 text-right">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-primary toggle-view" data-view="user">
                                    <i class="mdi mdi-account"></i> User View
                                </button>
                                <button type="button" class="btn btn-secondary toggle-view" data-view="program">
                                    <i class="mdi mdi-view-dashboard"></i> Program View
                                </button>
                            </div>
                        </div>
                    </div>

                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{ $message }}</p>
                    </div>
                    @endif
                    
                    @if(session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                    @endif

                    <!-- User View - Show programs under a user -->
                    <div id="user-view" class="view-section" style="{{ $viewType == 'user' ? 'display:block' : 'display:none' }}">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label>Select User:</label>
                                <select id="user-selector" class="form-control select2">
                                    <option value="">-- Select User --</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" {{ $selectedUserId == $user->id ? 'selected' : '' }}>
                                            {{ $user->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div id="user-programs-container">
                            @if($selectedUserId && $userPrograms->isNotEmpty())
                                <form action="{{ route('user.access.store') }}" method="POST" id="user-form">
                                    @csrf
                                    <input type="hidden" name="view_type" value="user">
                                    <input type="hidden" name="user_id" value="{{ $selectedUserId }}">
                                    <input type="hidden" name="store_id" value="{{ Auth::user()->store_id }}">
                                    
                                    <div class="container">
                                        <h4>Program Access for: <strong>{{ $selectedUserName }}</strong></h4>
                                        <ul style="list-style: none; padding: 0;">
                                            @foreach($userPrograms as $primaryName => $group)
                                                <li>
                                                    <div class="form-check mb-2">
                                                        <input type="checkbox" 
                                                               class="form-check-input primary-checkbox"
                                                               id="user_primary_{{ \Str::slug($primaryName) }}"
                                                               data-primary="{{ \Str::slug($primaryName) }}"
                                                               style="transform: scale(1.3); margin-right: 8px;">
                                                        <label class="form-check-label fw-bold" 
                                                               style="font-size: 16px;"
                                                               for="user_primary_{{ \Str::slug($primaryName) }}">
                                                            {{ $primaryName }}
                                                        </label>
                                                    </div>
                                                    <ul style="list-style: none; padding-left: 20px;">
                                                        @foreach($group as $menu)
                                                            <li>
                                                                <div class="form-check">
                                                                    <input class="form-check-input child-checkbox" 
                                                                           data-primary="{{ \Str::slug($primaryName) }}"
                                                                           type="checkbox"
                                                                           name="menu_details[]"
                                                                           id="menu_{{ $menu->id }}"
                                                                           value="{{ $menu->id }}"
                                                                           {{ $menu->checked ? 'checked' : '' }}>
                                                                    <label class="form-check-label" for="menu_{{ $menu->id }}">
                                                                        {{ $menu->secondary }}
                                                                    </label>
                                                                    <input type="hidden" name="primary[{{ $menu->id }}]" value="{{ $menu->primary_id }}">
                                                                </div>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <button type="submit" class="btn btn-primary mt-3">Save User Access</button>
                                </form>
                            @elseif($selectedUserId)
                                <div class="alert alert-info">
                                    No programs available for this user. Please contact admin.
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Program View - Show users under a program -->
                    <div id="program-view" class="view-section" style="{{ $viewType == 'program' ? 'display:block' : 'display:none' }}">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label>Select Program:</label>
                                <select id="program-selector" class="form-control select2">
                                    <option value="">-- Select Program --</option>
                                    @foreach($allPrograms as $program)
                                        <option value="{{ $program->id }}" {{ $selectedProgramId == $program->id ? 'selected' : '' }}>
                                             {{ $program->secondary }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div id="program-users-container">
                            @if($selectedProgramId && $programUsers->isNotEmpty())
                                <form action="{{ route('user.access.store') }}" method="POST" id="program-form">
                                    @csrf
                                    <input type="hidden" name="view_type" value="program">
                                    <input type="hidden" name="program_id" value="{{ $selectedProgramId }}">
                                    <input type="hidden" name="store_id" value="{{ Auth::user()->store_id }}">
                                    
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>Select All</th>
                                                    <th>User Name</th>
                                                    <th>Email</th>
                                                    <th>Access Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($programUsers as $user)
                                                <tr>
                                                    <td>
                                                        <input type="checkbox" 
                                                               class="form-check-input user-access-checkbox"
                                                               name="user_ids[]"
                                                               value="{{ $user->id }}"
                                                               data-user="{{ $user->name }}"
                                                               {{ $user->has_access ? 'checked' : '' }}>
                                                    </td>
                                                    <td>{{ $user->name }}</td>
                                                    <td>{{ $user->email }}</td>
                                                    <td id="status-{{ $user->id }}">
                                                        @if($user->has_access)
                                                            <span class="badge badge-success">Enabled</span>
                                                        @else
                                                            <span class="badge badge-danger">Disabled</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-3">
                                        <button type="button" id="select-all-users" class="btn btn-info btn-sm">Select All</button>
                                        <button type="button" id="deselect-all-users" class="btn btn-warning btn-sm">Deselect All</button>
                                        <button type="submit" class="btn btn-primary ml-2">Save Program Access</button>
                                    </div>
                                </form>
                            @elseif($selectedProgramId)
                                <div class="alert alert-info">
                                    No users found for this program.
                                </div>
                            @endif
                        </div>
                    </div>

                    <a href="{{ route('store.menu', ['id' => $selectedUserId ?? 0]) }}" class="btn btn-secondary mt-3">Back to Individual Menu</a>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
$(document).ready(function() {
    // Toggle between views
    $('.toggle-view').on('click', function() {
        var view = $(this).data('view');
        $('.view-section').hide();
        $('#' + view + '-view').show();
        
        // Update button styles
        $('.toggle-view').removeClass('btn-primary').addClass('btn-secondary');
        $(this).removeClass('btn-secondary').addClass('btn-primary');
        
        // Save view preference to session or URL
        $.ajax({
            url: '{{ route("user.access.setView") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                view_type: view
            }
        });
    });
    
    // User selector change
    $('#user-selector').on('change', function() {
        var userId = $(this).val();
        if(userId) {
            window.location.href = '{{ route("user.access") }}?user_id=' + userId + '&view=user';
        }
    });
    
    // Program selector change
    $('#program-selector').on('change', function() {
        var programId = $(this).val();
        if(programId) {
            window.location.href = '{{ route("user.access") }}?program_id=' + programId + '&view=program';
        }
    });
    
    // Primary checkbox functionality for user view
    $('.primary-checkbox').on('change', function() {
        let primary = $(this).data('primary');
        let isChecked = $(this).is(':checked');
        $('.child-checkbox[data-primary="' + primary + '"]').prop('checked', isChecked);
    });
    
    $('.child-checkbox').on('change', function() {
        let primary = $(this).data('primary');
        let total = $('.child-checkbox[data-primary="' + primary + '"]').length;
        let checked = $('.child-checkbox[data-primary="' + primary + '"]:checked').length;
        $('#user_primary_' + primary).prop('checked', total === checked);
    });
    
    // Select/Deselect all users in program view
    $('#select-all-users').on('click', function() {
        $('.user-access-checkbox').prop('checked', true);
        $('.user-access-checkbox').each(function() {
            var userId = $(this).val();
            $('#status-' + userId).html('<span class="badge badge-success">Enabled</span>');
        });
    });
    
    $('#deselect-all-users').on('click', function() {
        $('.user-access-checkbox').prop('checked', false);
        $('.user-access-checkbox').each(function() {
            var userId = $(this).val();
            $('#status-' + userId).html('<span class="badge badge-danger">Disabled</span>');
        });
    });
    
    // Live status update when checkbox changes
    $('.user-access-checkbox').on('change', function() {
        var userId = $(this).val();
        var isChecked = $(this).is(':checked');
        if(isChecked) {
            $('#status-' + userId).html('<span class="badge badge-success">Enabled</span>');
        } else {
            $('#status-' + userId).html('<span class="badge badge-danger">Disabled</span>');
        }
    });
});
</script>


<!-- jQuery (if not already included) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>


<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {

    // Initialize Select2 for program dropdown
    $('#program-selector').select2({
        placeholder: "Search and select a program",
        allowClear: true,
        width: '100%'
    });
     $('#user-selector').select2({
        placeholder: "Select User",
        allowClear: true,
        width: '100%'
    });

});
</script>

@endsection