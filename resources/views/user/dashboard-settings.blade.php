@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Dashboard Widgets for {{ $targetUser->name }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                            <p class="card-description">Select which dashboard widgets this user can see</p>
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

                    @if(empty($availableWidgets))
                    <div class="alert alert-info">
                        <p>No dashboard widgets available. Please enable widgets in store settings first.</p>
                    </div>
                    @else
                    <form action="{{ route('user.dashboard.settings.store', ['id' => $targetUser->id]) }}" method="POST">
                        @csrf
                        
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                       <th style="width: 50px; text-align:center;">Enable</th>

                                        <th>Widget Name</th>
                                        <!-- <th>Description</th> -->
                                    </tr>
                                </thead>
                               <tbody>
    @foreach($availableWidgets as $widget)
    <tr>
      <td class="text-center align-middle">
    <div class="form-check d-flex justify-content-center m-0">
        <input 
            class="form-check-input widget-checkbox mt-0"
            type="checkbox"
            name="widgets[]"
            id="widget_{{ $widget['key'] }}"
            value="{{ $widget['key'] }}"
            {{ isset($userSettings[$widget['key']]) && $userSettings[$widget['key']] == 1 ? 'checked' : '' }}>
    </div>
</td>

        <td>
            <label class="form-check-label" for="widget_{{ $widget['key'] }}">
                {{ $widget['name'] }}
            </label>
        </td>
        <!-- <td>{{ $widget['description'] }}</td> -->
    </tr>
    @endforeach
</tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Save Dashboard Settings</button>
                            <a href="{{ url()->previous() }}" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function() {
        // Select all functionality
        $('#selectAll').on('click', function() {
            var isChecked = $(this).is(':checked');
            $('.widget-checkbox').prop('checked', isChecked);
        });
        
        // If any checkbox is unchecked, uncheck the "Select All" checkbox
        $('.widget-checkbox').on('change', function() {
            if (!$(this).is(':checked')) {
                $('#selectAll').prop('checked', false);
            }
            
            // Check if all checkboxes are checked
            var allChecked = $('.widget-checkbox').length === $('.widget-checkbox:checked').length;
            $('#selectAll').prop('checked', allChecked);
        });
    });
</script>
@endsection