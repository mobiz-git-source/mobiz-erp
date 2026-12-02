@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Shift Wise Products</h1></div><div class="mz-right"></div></div>
      <div class="mz-card skin-body">
                
                <a href="{{ route('shift_wise_products.create') }}" class="btn btn-primary mb-3">Add New</a>

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($shiftWiseProducts as $product)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $product->product->name ?? 'N/A' }}</td>
                                <td>
                                    {{ ucwords($product->type) }}
                                    @if(strtolower($product->type) === 'wastage source')
                                        @if($product->wastage_product_id && isset($wastageNames[$product->wastage_product_id]))
                                            <span class="text-muted">→ {{ $wastageNames[$product->wastage_product_id] }}</span>
                                        @else
                                            <span class="text-danger" title="Edit and choose which wastage item this source feeds">→ not linked</span>
                                        @endif
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <a href="{{ route('shift_wise_products.edit', $product->id) }}" class="btn btn-warning btn-sm">Edit</a>
                                    <form action="{{ route('shift_wise_products.destroy', $product->id) }}" method="POST" style="display:inline-block;"
                                          onsubmit="return confirm('Remove {{ addslashes($product->product->name ?? 'this product') }} from Shift Wise Products?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
