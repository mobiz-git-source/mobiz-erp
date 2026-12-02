@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Draft Stock Transfers</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('stock-transfer/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{$message}}</p>
                    </div>
                    @endif
                    
                    <!-- Filter Form -->
                    <form method="GET" action="{{ route('product-stock-transfer.draft-index') }}" class="mb-4">
                        <div class="row mz-filters">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="select_from_location">From Location</label>
                                    <select name="select_from_location" id="select_from_location" class="form-control">
                                        <option value="">All From Locations</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}" {{ request('select_from_location') == $location->id ? 'selected' : '' }}>
                                                {{ $location->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="select_to_location">To Location</label>
                                    <select name="select_to_location" id="select_to_location" class="form-control">
                                        <option value="">All To Locations</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}" {{ request('select_to_location') == $location->id ? 'selected' : '' }}>
                                                {{ $location->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4" style="display: flex; align-items: flex-end;">
                                <div class="form-group" style="width: 100%;">
                                    <button type="submit" class="btn btn-primary" style="margin-right: 10px;">
                                        <i class="mdi mdi-filter"></i> Filter
                                    </button>
                                    <a href="{{ route('product-stock-transfer.draft-index') }}" class="btn btn-secondary">
                                        <i class="mdi mdi-refresh"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <p class="card-description"></p>
                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Transfer No</th>
                                    <th>From Location</th>
                                    <th>To Location</th>
                                    <!-- <th>Production No</th> -->
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($production))
                                    @foreach($production as $key=>$bm)
                                    <tr>
                                        <td class="name">{{$bm->in_date}}</td>
                                        <td class="name">{{$bm->invoice_no}}</td>
                                        <td>{{ $bm->fromLocation ? $bm->fromLocation->name : 'N/A' }}</td>
                                        <td>{{ $bm->toLocation ? $bm->toLocation->name : 'N/A' }}</td>
                                        <!-- <td>@foreach($bm->productionOrder as $order){{$order->invoice_no}} @endforeach</td> -->
                                        <td>
                                            <a class="btn btn-minier btn-warning btn-edit" href="{{ route('product-stock-transfer.edit', $bm->id) }}">
                                                Confirm
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                @else
                                <tr>
                                    <td colspan="5" class="text-center">
                                        @if(request('select_from_location') || request('select_to_location'))
                                            No records found for the selected filters!
                                        @else
                                            No records found!
                                        @endif
                                    </td>
                                </tr>
                                @endif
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
<!-- Optional: Add JavaScript for enhanced filtering if needed -->
<script>
    $(document).ready(function() {
        // Initialize select2 for better dropdown UX (optional)
        $('#select_from_location, #select_to_location').select2({
            placeholder: "Select location",
            allowClear: true
        });
        
        // Auto-submit form on filter change (optional)
        $('#select_from_location, #select_to_location').on('change', function() {
            // Uncomment below to auto-submit on change
            // $(this).closest('form').submit();
        });
    });
</script>
@endsection