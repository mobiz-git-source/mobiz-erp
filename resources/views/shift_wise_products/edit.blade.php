@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Shift Wise Product</h1></div><div class="mz-right"></div></div>
      <div class="mz-card skin-body">
                

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('shift_wise_products.update', $shiftWiseProduct->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @php
                        $currentProduct = old('product_id', $shiftWiseProduct->product_id);
                        // shift_wise_products.type is stored lowercase (enum), compare case-insensitively
                        $currentType = strtolower(old('type', $shiftWiseProduct->type));
                        $types = [
                            'Consumed'       => 'Consumed — shift input split by production quantity (e.g. Dates Khalas)',
                            'Produced'       => 'Produced — by-product split by what was consumed (e.g. Seeds, Rejected Dates)',
                            'Wastage'        => 'Wastage — one total per shift, split by chocolate used (e.g. Chocolate Wastage)',
                            'Wastage Source' => 'Wastage Source — the chocolate component the wastage comes from',
                        ];
                    @endphp

                    <div class="form-group">
                        <label>Product</label>
                        <select class="form-control select2" name="product_id" required>
                            <option value="">Select Product</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}" {{ (string) $currentProduct === (string) $product->id ? 'selected' : '' }}>{{ $product->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Type</label>
                        <select class="form-control" name="type" id="type" required>
                            @foreach($types as $value => $label)
                                <option value="{{ $value }}" {{ $currentType === strtolower($value) ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    @php $currentWastage = old('wastage_product_id', $shiftWiseProduct->wastage_product_id); @endphp
                    <div class="form-group" id="wastageLinkGroup" style="display:none;">
                        <label>Feeds wastage item <span class="text-danger">*</span></label>
                        <select class="form-control" name="wastage_product_id" id="wastage_product_id">
                            <option value="">Select the wastage item this source feeds</option>
                            @foreach($wastageProducts as $wp)
                                <option value="{{ $wp->id }}" {{ (string) $currentWastage === (string) $wp->id ? 'selected' : '' }}>{{ $wp->name }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted">At shift close, this item's wastage is split by how much of this source each production used.
                            @if($wastageProducts->isEmpty()) <span class="text-danger">No Wastage item set up yet — add it first (type Wastage).</span> @endif
                        </small>
                    </div>

                    <button type="submit" class="btn btn-primary">Update</button>
                    <a href="{{ route('shift_wise_products.index') }}" class="btn btn-light">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@section('script')
<script>
    $(function () {
        if ($.fn.select2) { $('select.select2').select2({ width: '100%' }); }

        // The wastage link is only for type "Wastage Source"
        function toggleWastageLink() {
            var isSource = $('#type').val() === 'Wastage Source';
            $('#wastageLinkGroup').toggle(isSource);
            $('#wastage_product_id').prop('required', isSource);
        }
        $('#type').on('change', toggleWastageLink);
        toggleWastageLink();
    });
</script>
@endsection
