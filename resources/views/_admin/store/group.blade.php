@extends('admin::layouts.layout')
@section('content')
{{-- (2026-11-25) Group company: is this company a group, and which companies are its members --}}
<div class="main-panel">
<div class="content-wrapper">
<div class="card">
<div class="card-body">
  <h4 class="card-title">Group – {{ $store->name }}
    <a href="{{ route('admin.store.index') }}" class="btn btn-secondary btn-sm float-right">Back to Stores</a>
  </h4>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
  @if($memberOf)
    <div class="alert alert-info">This company is a member of the group <b>{{ $groups[$memberOf] ?? ('#' . $memberOf) }}</b>. To change that, open that group's page.</div>
  @else
  <p class="text-muted">A group is a company of its own with its own login (create it like any company first). Its users see the group dashboard, make fund transfers between the companies and see consolidated reports. Tick <b>Group › …</b> menus for it in Menu.</p>
  <form method="POST" action="{{ route('admin.store.group.update', $store->id) }}">
    @csrf
    <div class="form-check mb-3">
      <input type="checkbox" class="form-check-input" id="is_group" name="is_group" value="1" {{ $store->is_group ? 'checked' : '' }} style="margin-left:0">
      <label class="form-check-label" for="is_group" style="margin-left:22px"><b>This company is a group</b></label>
    </div>
    <h6>Member companies</h6>
    <div class="row">
      @foreach($stores as $s)
        @php $other = $inOther[$s->id] ?? null; $dis = $s->is_group || $other; @endphp
        <div class="col-md-4 mb-2">
          <label style="{{ $dis ? 'opacity:.5' : '' }}">
            <input type="checkbox" name="members[]" value="{{ $s->id }}" {{ in_array($s->id, $members) ? 'checked' : '' }} {{ $dis ? 'disabled' : '' }}>
            {{ $s->id }} · {{ $s->name }} {{ (int) $s->status === 1 ? '' : '(inactive)' }}
            @if($s->is_group)<small class="text-muted">(a group)</small>@elseif($other)<small class="text-muted">(in {{ $groups[$other] ?? 'another group' }})</small>@endif
          </label>
        </div>
      @endforeach
    </div>
    <button type="submit" class="btn btn-primary mt-2">Save</button>
  </form>
  @endif
</div>
</div>
</div>
</div>
@endsection
