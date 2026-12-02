{{-- (2026-11-16) Shared modern list for simple masters.
  @include('partials.mz-master-list', [
    'title' => 'Container types', 'sub' => 'Used on ASNs and freight', 'icon' => 'mdi-cube-outline',
    'newUrl' => route('x.create'), 'newLabel' => 'New container type',       // optional
    'heads' => ['Name', ['Rate', 'n']],                                       // 'n' = right aligned
    'rows' => [ ['cells' => ['20GP', ['1,200.00', 'n'], ['<b>raw</b>', '', true]], 'edit' => url, 'delete' => url, 'view' => url, 'name' => '20GP',
                 'extra' => [['url' => .., 'icon' => 'mdi-restore', 'title' => 'Reset', 'method' => 'POST'|'GET', 'confirm' => '...']]] ],
    'noun' => 'container type', 'extraRight' => '<a ...>' (raw html, optional), 'empty' => 'No container types yet.' ])
  Delete posts DELETE with an idempotency token after a confirm; 'deleteMethod' => 'GET'|'POST' for old routes. --}}
@include('partials.mz-style')
@php
  $noun = $noun ?? 'record';
  $rows = $rows ?? [];
  $heads = $heads ?? ['Name'];
  $hasAct = collect($rows)->contains(fn ($r) => !empty($r['edit']) || !empty($r['delete']) || !empty($r['view']) || !empty($r['extra']));
  $deleteMethod = strtoupper($deleteMethod ?? 'DELETE');
@endphp
<style>
  .mml td.n, .mml th.n { text-align:right; white-space:nowrap; }
  .mml .act { display:flex; gap:4px; justify-content:flex-end; }
  .mml .act a, .mml .act button { width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center; border:1px solid var(--line); border-radius:8px; color:#475569; background:#fff; padding:0; cursor:pointer; }
  .mml .act a:hover, .mml .act button:hover { border-color:#c9cdf8; color:var(--accent); }
  .mml .act button.del:hover { border-color:#f3d3d3; color:var(--bad); background:var(--bad-soft); }
  .mml .act form { margin:0; display:inline; }
  .mml .num { color:var(--muted); width:46px; }
  .mml tbody tr:hover td { background:#fafbff; }
  .mml .empty { text-align:center; color:var(--muted); padding:22px !important; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mml">
      <div class="mz-hero">
        <div><h1>@if(!empty($icon))<i class="mdi {{ $icon }}"></i> @endif{{ $title }}</h1>@if(!empty($sub))<p>{{ $sub }}</p>@endif</div>
        <div class="mz-right">
          {!! $extraRight ?? '' !!}
          @if(!empty($newUrl))<a class="mz-hb solid" href="{{ $newUrl }}"><i class="mdi mdi-plus"></i> {{ $newLabel ?? 'New ' . $noun }}</a>@endif
          @if(!empty($backUrl))@include('partials.back-link', ['url' => $backUrl])@endif
        </div>
      </div>
      @foreach(['success' => 'ok', 'info' => 'info', 'error' => 'err', 'warning' => 'err'] as $k => $cls)
        @if(session($k))<div class="mz-alert {{ $cls }}">{{ session($k) }}</div>@endif
      @endforeach
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h">
          <h3>{{ count($rows) }} {{ \Illuminate\Support\Str::plural($noun, count($rows)) }}</h3>
          <input class="mz-search" id="mmlQ" placeholder="Search…" autocomplete="off">
        </div>
        <div class="mz-scroll" style="max-height:calc(100vh - 260px); overflow:auto">
          <table class="mz-tbl" id="mmlTbl">
            <thead><tr>
              <th class="num">#</th>
              @foreach($heads as $h)@php $h = (array) $h; @endphp<th class="{{ $h[1] ?? '' }}">{{ $h[0] }}</th>@endforeach
              @if($hasAct)<th style="width:1%"></th>@endif
            </tr></thead>
            <tbody>
              @forelse($rows as $i => $r)
                <tr>
                  <td class="num">{{ $i + 1 }}</td>
                  @foreach($r['cells'] as $c)@php $c = is_array($c) ? $c : [$c]; @endphp
                    <td class="{{ $c[1] ?? '' }}">@if(!empty($c[2])){!! $c[0] !!}@else{{ $c[0] }}@endif</td>
                  @endforeach
                  @if($hasAct)
                    <td><div class="act">
                      @foreach(($r['extra'] ?? []) as $x)
                        @if(strtoupper($x['method'] ?? 'GET') === 'GET')
                          <a href="{{ $x['url'] }}" title="{{ $x['title'] }}" @if(!empty($x['confirm'])) onclick="return confirm('{{ addslashes($x['confirm']) }}')" @endif><i class="mdi {{ $x['icon'] }}"></i></a>
                        @else
                          <form action="{{ $x['url'] }}" method="POST" @if(!empty($x['confirm'])) onsubmit="return confirm('{{ addslashes($x['confirm']) }}')" @endif>
                            @csrf<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                            <button type="submit" title="{{ $x['title'] }}"><i class="mdi {{ $x['icon'] }}"></i></button>
                          </form>
                        @endif
                      @endforeach
                      @if(!empty($r['view']))<a href="{{ $r['view'] }}" title="View"><i class="mdi mdi-eye-outline"></i></a>@endif
                      @if(!empty($r['edit']))<a href="{{ $r['edit'] }}" title="Edit"><i class="mdi mdi-pencil-outline"></i></a>@endif
                      @if(!empty($r['delete']))
                        @if($deleteMethod === 'GET')
                          <a href="{{ $r['delete'] }}" class="del-link" title="Delete" onclick="return confirm('Delete {{ addslashes($noun) }} {{ addslashes($r['name'] ?? '') }}?')"><i class="mdi mdi-trash-can-outline"></i></a>
                        @else
                          <form action="{{ $r['delete'] }}" method="POST" onsubmit="return confirm('Delete {{ addslashes($noun) }} {{ addslashes($r['name'] ?? '') }}?')">
                            @csrf @if($deleteMethod !== 'POST') @method($deleteMethod) @endif
                            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                            <button type="submit" class="del" title="Delete"><i class="mdi mdi-trash-can-outline"></i></button>
                          </form>
                        @endif
                      @endif
                    </div></td>
                  @endif
                </tr>
              @empty
                <tr><td colspan="{{ count($heads) + 2 }}" class="empty">{{ $empty ?? 'Nothing here yet.' }}</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
document.getElementById('mmlQ').addEventListener('input', function () {
  var v = this.value.trim().toLowerCase();
  document.querySelectorAll('#mmlTbl tbody tr').forEach(function (tr) { if (!tr.querySelector('.empty')) tr.style.display = !v || tr.textContent.toLowerCase().indexOf(v) >= 0 ? '' : 'none'; });
});
</script>
