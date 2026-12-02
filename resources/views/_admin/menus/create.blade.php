@extends('admin::layouts.layout')

@push('styles')
    {{-- Select2 + Bootstrap 5 theme --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

    <style>
        /* Make Select2 match the height / look of .form-control / .form-select */
        .select2-container--bootstrap-5 .select2-selection {
            min-height: calc(1.5em + 0.75rem + 2px);
        }
        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            line-height: 1.5;
            padding: 0.375rem 0.75rem;
        }
        .select2-container--bootstrap-5 .select2-selection--single {
            padding: 0;
        }
    </style>
@endpush

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            <h1 class="card-title">Create Menu</h1>
                        </div>
                    </div>

            @if(session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.menus.store') }}" method="POST" id="menuForm">
                @csrf
<input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label for="primary_menu_id" class="form-label">
                            Primary Menu <span class="text-danger">*</span>
                        </label>

                        <select name="primary"
                                id="primary_menu_id"
                                class="form-select select2"
                                data-placeholder="Select Primary Menu"
                                required>
                            <option value=""></option>
                            @foreach($primaryMenus as $primaryMenu)
                                <option value="{{ $primaryMenu->id }}"
                                    {{ old('primary') == $primaryMenu->id ? 'selected' : '' }}>
                                    {{ $primaryMenu->primary }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="menu_name" class="form-label">
                            Secondary Name <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               name="secondary"
                               id="menu_name"
                               class="form-control"
                               value="{{ old('secondary') }}"
                               placeholder="Enter menu name"
                               required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="menu_url" class="form-label">Menu URL</label>

                        <input type="text"
                               name="menu_url"
                               id="menu_url"
                               class="form-control"
                               value="{{ old('menu_url') }}"
                               placeholder="Enter menu URL">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="display_order" class="form-label">Display Order</label>

                        <input type="number"
                               name="display_order"
                               id="display_order"
                               class="form-control"
                               value="{{ old('display_order') }}"
                               placeholder="e.g. 1.5"
                               step="0.01"
                               min="-9999"
                               inputmode="decimal">

                        <div class="form-text">
                        </div>
                    </div>
                    @if(\Illuminate\Support\Facades\Schema::hasColumn('menus', 'is_dashboard'))
                    <div class="col-md-6 mb-3">
                        <label class="form-label d-block">Section dashboard</label>
                        <label style="font-weight:normal"><input type="checkbox" name="is_dashboard" value="1" {{ old('is_dashboard') ? 'checked' : '' }}>
                          This menu is its section's dashboard</label>
                    </div>
                    @endif

                </div>

              
                              <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Submit<i class="fas fa-save"></i></button>
                 </div>
            </form>
        </div>
    </div>

</div>
 </div>

</div>
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function () {
            // Init Select2
            $('.select2').select2({
                placeholder: 'Select Primary Menu',
                allowClear: true,
                width: '100%'
            });

            // Keep Select2 in sync with the Reset button
            $('#menuForm').on('reset', function () {
                setTimeout(function () {
                    $('#primary_menu_id').val(null).trigger('change');
                }, 0);
            });
        });
    </script>
@endsection