@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>

.btn-add-fab {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: linear-gradient(
        135deg,
        #667eea 0%,
        #764ba2 100%
    );
    color: white;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(0,0,0,.2);
}

.btn-add-fab:hover {
    color: white;
    transform: translateY(-2px);
}

</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Contracts</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('contracts.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    <div class="d-flex justify-content-between align-items-center mb-3">
 
                        

                        

                    </div>
@if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    <div class="table-responsive">

                        <table id="value-table"
                               class="table table-hover">

                            <thead>

                                <tr>

                                    <th>#</th>


                                    <th>Party Type</th>

                                    <th>Party</th>
                                    <th>Contract No</th>

                                    <th>Contract Date</th>

                                    <th>Start Date</th>

                                    <th>Expiry Date</th>

                                    <th>Value</th>

                                    <th>Status</th>

                                    <th width="130">Action</th>

                                </tr>

                            </thead>

                            <tbody>
                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection

@push('scripts')

<script>

$(document).ready(function () {

    $('#value-table').DataTable({

        processing: true,

        serverSide: true,

        ajax: "{{ route('contracts.data') }}",

        order: [
            [4, 'desc']
        ],

        columns: [

            {
                data: 'DT_RowIndex',
                name: 'DT_RowIndex',
                orderable: false,
                searchable: false
            },

           

            {
                data: 'party_type',
                name: 'party_type'
            },

            {
                data: 'party_name',
                name: 'party_name',
                orderable: false
            },
 {
                data: 'contract_number',
                name: 'contract_number'
            },
            {
                data: 'contract_date',
                name: 'contract_date'
            },

            {
                data: 'start_date',
                name: 'start_date'
            },

            {
                data: 'expiry_date',
                name: 'expiry_date'
            },

            {
                data: 'contract_value_display',
                name: 'contract_value',
                orderable: false
            },

            {
                data: 'effective_status',
                name: 'status',
                orderable: false
            },

            {
                data: 'actions',
                name: 'actions',
                orderable: false,
                searchable: false
            }

        ]

    });

});

</script>

@endpush