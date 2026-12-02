@extends('layouts.layout')

@section('title', 'Preview Product Import')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Preview Product Import</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if(count($preview) > 0)
                        <form action="{{ route('product.import.confirm') }}" method="POST">
                            @csrf

                            <div class="table-responsive" style="max-height:600px; overflow:auto;">
                                <table class="table table-bordered table-striped" id="previewTable">
                                 <thead class="table-light" style="position: sticky; top:0; z-index: 10;">
    <tr>
        <th>Row</th>
        <th>Product Name</th>
        <th>Alternate Name</th>
        <th>Alternate Name Export</th>
        <th>Product Type</th>
        <th>Category</th>
        <th>Tax</th>
        <th>Shelf Life Unit</th>
        <th>Shelf Life Value</th>
        <th>Status</th>
        <th>Units</th>
        <th>Unit Names</th>
        <th>Validation Status</th>
        <th>Errors</th>
    </tr>
</thead>
<tbody>
    @foreach($preview as $row)
        <tr @if($row['has_errors']) class="table-danger" @endif>
            <td>{{ $row['row'] }}</td>
            <td>{{ $row['name'] }}</td>
            <td>{{ $row['alternate_name'] ?? '-' }}</td>
            <td>{{ $row['alternate_name_export'] ?? '-' }}</td>
            <td>{{ $row['product_type'] }}</td>
            <td>{{ $row['category'] }}</td>
            <td>{{ $row['tax'] }}</td>
            <td>{{ $row['shelf_life_unit'] ?? '-' }}</td>
            <td>{{ $row['shelf_life_value'] ?? '-' }}</td>
            <td>
                <span class="badge badge-{{ $row['status'] === 1 ? 'success' : 'danger' }}">
                    {{ $row['status'] === 1 ? 'Active' : 'Inactive' }}
                </span>
            </td>
            <td>
                <span class="badge badge-info">{{ $row['units'] }}</span>
            </td>
            <td>
                @if(!empty($row['unit_names']))
                    {{ implode(', ', $row['unit_names']) }}
                @else
                    <span class="text-muted">-</span>
                @endif
            </td>
            <td>
                @if($row['has_errors'])
                    <span class="badge badge-danger">Error</span>
                @else
                    <span class="badge badge-success">OK</span>
                @endif
            </td>
            <td>
                @if(!empty($row['errors']))
                    <ul class="mb-0">
                        @foreach($row['errors'] as $error)
                            <li class="text-danger">{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            </td>
        </tr>
    @endforeach
</tbody>
                                </table>
                            </div>

                            <div class="mt-3">
                                @if(!$hasErrors)
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> 
                                        <strong>Summary:</strong> 
                                        {{ count($preview) }} product(s) will be imported with 
                                        {{ collect($preview)->sum(function($product) { return $product['units']; }) }} unit(s).
                                    </div>
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-check"></i> Confirm Import ({{ count($preview) }} products)
                                    </button>
                                @else
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle"></i> 
                                        Please fix the errors in your Excel file and upload again to enable import.
                                    </div>
                                @endif
                                <a href="{{ route('product.create') }}" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-warning">No data to preview.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection