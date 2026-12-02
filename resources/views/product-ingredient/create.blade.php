@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New Product Ingredient</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form ing-form">
                    @include('product-ingredient._form', ['ingredient' => null, 'ingredients' => collect(), 'productId' => null])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('script')
    @include('product-ingredient._form-script')
@endsection
