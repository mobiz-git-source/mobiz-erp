{{-- Back button. Usage: @include('partials.back-link', ['url' => route('...'), 'label' => 'Back'])
     Uses the theme's own small button (btn btn-sm), so its shape and size are exactly
     the same as Confirm and the other buttons next to it. --}}
@once
<style>
    .btn.btn-back {
        display: inline-flex; align-items: center; gap: 5px; vertical-align: middle;
        background: #fff; color: #374151; border-color: #d5d9e2;
    }
    .btn.btn-back i { font-size: 14px; line-height: 1; transition: transform .15s; }
    .btn.btn-back:hover, .btn.btn-back:focus { background: #f5f6ff; border-color: #c7cbf5; color: #4338ca; }
    .btn.btn-back:hover i { transform: translateX(-2px); }
</style>
@endonce
<a href="{{ $url }}" class="btn btn-sm btn-back" title="{{ $label ?? 'Back' }}"><i class="mdi mdi-arrow-left"></i>{{ $label ?? 'Back' }}</a>
