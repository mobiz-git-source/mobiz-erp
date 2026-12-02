@extends('layouts.layout')
@section('content')
{{-- (2026-11-17) modern form. The description field was named "w3review", so it was never saved: now "description". --}}
@include('partials.mz-style')
@php $dn = fn ($s) => html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5); @endphp
<style>
  .cgf { padding:20px; max-width:720px; }
  .cgf .f { margin-bottom:16px; }
  .cgf label { display:block; font-size:.74rem; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; margin-bottom:6px; }
  .cgf label.req:after { content:" *"; color:#dc2626; }
  .cgf input, .cgf textarea { width:100%; border:1px solid var(--line); border-radius:8px; padding:9px 12px; font-size:.88rem; background:#fff; }
  .cgf input { height:40px; }
  .cgf input:focus, .cgf textarea:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .cgf .acts { display:flex; gap:10px; }
  .cgf .sv { height:38px; padding:0 22px; border:0; border-radius:9px; background:var(--accent); color:#fff; font-weight:800; font-size:.85rem; cursor:pointer; }
  .cgf .cn { height:38px; padding:0 18px; border:1px solid var(--line); border-radius:9px; background:#fff; color:#374151; font-weight:700; font-size:.85rem; display:inline-flex; align-items:center; text-decoration:none; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Edit {{ $dn($customerGroup->name) }}</h1><p>Customer group</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ url('customer-group') }}"><i class="mdi mdi-arrow-left"></i> Back</a></div>
      </div>

      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="mz-card">
        <form class="cgf" action="{{ route('customer-group.update', $customerGroup->id) }}" method="POST" id="cgfForm">
          @csrf
          @method('PUT')
          <input type="hidden" name="id" value="{{ $customerGroup->id }}">
          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
          <div class="f">
            <label class="req" for="name">Name</label>
            <input type="text" id="name" name="name" required maxlength="191" value="{{ old('name', $dn($customerGroup->name)) }}" autofocus>
          </div>
          <div class="f">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3">{{ old('description', $dn($customerGroup->description)) }}</textarea>
          </div>
          <div class="acts">
            <button type="submit" class="sv" id="cgfBtn">Update group</button>
            <a class="cn" href="{{ url('customer-group') }}">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
  document.getElementById('cgfForm').addEventListener('submit', function () { var b = document.getElementById('cgfBtn'); b.disabled = true; b.textContent = 'Saving…'; });
</script>
@endsection
