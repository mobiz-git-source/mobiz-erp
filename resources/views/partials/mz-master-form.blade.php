{{-- (2026-11-16) Shared modern create / edit form for simple masters.
  @include('partials.mz-master-form', [
    'title' => 'New container type', 'sub' => '...', 'action' => route('x.store'), 'method' => 'POST' | 'PUT',
    'backUrl' => route('x.index'), 'submit' => 'Save',
    'fields' => [
      ['name' => 'name', 'label' => 'Name', 'value' => $x->name ?? null, 'required' => true],
      ['name' => 'rate', 'label' => 'Rate', 'type' => 'number', 'step' => '0.01'],
      ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => ['A' => 'Alpha'], 'placeholder' => 'Select…'],
      ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea', 'wide' => true, 'hint' => '...'],
      ['name' => 'active', 'label' => 'Active', 'type' => 'checkbox', 'value' => 1],   // unticked sends nothing (like a plain checkbox); 'sendZero' => true sends 0
    ],
    'hidden' => ['id' => 5],  'multipart' => false ])
  old() input wins over 'value'. Number inputs have no spinner. An idempotency token is always sent. --}}
@include('partials.mz-style')
@php $method = strtoupper($method ?? 'POST'); @endphp
<style>
  .mmf .grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:14px 18px; padding:18px; }
  .mmf .wide { grid-column:1 / -1; }
  .mmf label.fl { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:4px; }
  .mmf label.fl.req::after { content:' *'; color:#dc2626; }
  .mmf .fc { width:100%; height:38px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.86rem; background:#fff; color:inherit; }
  .mmf textarea.fc { height:auto; min-height:80px; padding:8px 10px; }
  .mmf .fc:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .mmf input[type=number]::-webkit-outer-spin-button, .mmf input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .mmf input[type=number] { -moz-appearance:textfield; }
  .mmf .hint { font-size:.72rem; color:var(--muted); margin-top:3px; }
  .mmf .err { font-size:.74rem; color:var(--bad); margin-top:3px; font-weight:600; }
  .mmf .ck { display:flex; align-items:center; gap:8px; height:38px; font-weight:600; font-size:.86rem; }
  .mmf .bar { display:flex; justify-content:flex-end; gap:8px; padding:12px 18px; border-top:1px solid var(--line); }
  .mmf .bar .btn { border-radius:9px; font-weight:700; padding:8px 18px; }
  @media (max-width: 800px) { .mmf .grid { grid-template-columns:1fr; } }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mmf">
      <div class="mz-hero">
        <div><h1>{{ $title }}</h1>@if(!empty($sub))<p>{{ $sub }}</p>@endif</div>
        <div class="mz-right">@if(!empty($backUrl))@include('partials.back-link', ['url' => $backUrl])@endif</div>
      </div>
      @foreach(['success' => 'ok', 'info' => 'info', 'error' => 'err'] as $k => $cls)
        @if(session($k))<div class="mz-alert {{ $cls }}">{{ session($k) }}</div>@endif
      @endforeach
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <form class="mz-card" method="POST" action="{{ $action }}" @if(!empty($multipart)) enctype="multipart/form-data" @endif autocomplete="off">
        @csrf
        @if(!in_array($method, ['POST', 'GET']))@method($method)@endif
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        @foreach(($hidden ?? []) as $hn => $hv)<input type="hidden" name="{{ $hn }}" value="{{ $hv }}">@endforeach
        <div class="grid">
          @foreach($fields as $f)
            @php
              $type = $f['type'] ?? 'text'; $nm = $f['name']; $id = 'mmf_' . preg_replace('/\W/', '_', $nm);
              $val = old($nm, $f['value'] ?? null); $req = !empty($f['required']);
            @endphp
            <div class="{{ !empty($f['wide']) || $type === 'textarea' ? 'wide' : '' }}">
              @if($type === 'checkbox')
                <label class="ck">@if(!empty($f['sendZero']))<input type="hidden" name="{{ $nm }}" value="0">@endif<input type="checkbox" id="{{ $id }}" name="{{ $nm }}" value="1" {{ (string) $val === '1' || $val === true ? 'checked' : '' }}> {{ $f['label'] }}</label>
              @else
                <label class="fl {{ $req ? 'req' : '' }}" for="{{ $id }}">{{ $f['label'] }}</label>
                @if($type === 'select')
                  <select class="fc" id="{{ $id }}" name="{{ $nm }}" {{ $req ? 'required' : '' }}>
                    @if(array_key_exists('placeholder', $f))<option value="">{{ $f['placeholder'] }}</option>@endif
                    @foreach($f['options'] ?? [] as $ov => $ol)<option value="{{ $ov }}" {{ (string) $val === (string) $ov ? 'selected' : '' }}>{{ $ol }}</option>@endforeach
                  </select>
                @elseif($type === 'textarea')
                  <textarea class="fc" id="{{ $id }}" name="{{ $nm }}" rows="{{ $f['rows'] ?? 3 }}" {{ $req ? 'required' : '' }} placeholder="{{ $f['placeholder'] ?? '' }}">{{ $val }}</textarea>
                @else
                  <input class="fc" type="{{ $type }}" id="{{ $id }}" name="{{ $nm }}" value="{{ $val }}" {{ $req ? 'required' : '' }}
                    @if(isset($f['step'])) step="{{ $f['step'] }}" @endif @if(isset($f['min'])) min="{{ $f['min'] }}" @endif @if(isset($f['max'])) max="{{ $f['max'] }}" @endif
                    @if(isset($f['maxlength'])) maxlength="{{ $f['maxlength'] }}" @endif placeholder="{{ $f['placeholder'] ?? '' }}" {{ !empty($f['readonly']) ? 'readonly' : '' }}>
                @endif
              @endif
              @if(!empty($f['hint']))<div class="hint">{{ $f['hint'] }}</div>@endif
              @error($nm)<div class="err">{{ $message }}</div>@enderror
            </div>
          @endforeach
        </div>
        <div class="bar">
          @if(!empty($backUrl))<a href="{{ $backUrl }}" class="btn btn-light">Cancel</a>@endif
          <button type="submit" class="btn btn-primary" style="background:var(--accent);border-color:var(--accent)"><i class="mdi mdi-content-save-outline"></i> {{ $submit ?? 'Save' }}</button>
        </div>
      </form>
    </div>
  </div>
</div>
@if(!empty($fields[0]['name']))
<script>(function () { var e = document.getElementById('mmf_{{ preg_replace('/\W/', '_', $fields[0]['name']) }}'); if (e && !e.value) e.focus(); })();</script>
@endif
