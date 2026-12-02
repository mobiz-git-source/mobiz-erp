@foreach (['success' => ['ok', 'mdi-check-circle-outline'], 'error' => ['bad', 'mdi-alert-circle-outline'], 'info' => ['info', 'mdi-information-outline']] as $key => [$cls, $icon])
    @if (session($key))
        <div class="alert-q {{ $cls }}"><i class="mdi {{ $icon }}"></i><div>{{ session($key) }}</div></div>
    @endif
@endforeach
@if ($errors->any())
    <div class="alert-q bad"><i class="mdi mdi-alert-circle-outline"></i>
        <div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    </div>
@endif
