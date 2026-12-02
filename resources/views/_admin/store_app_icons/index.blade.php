@extends('admin::layouts.layout')
@section('content')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="col-12 grid-margin saico-page">

            <div class="saico-card">

                {{-- Header --}}
                <div class="saico-header">
                    <div class="saico-header__text">
                        
                        <h4 class="card-title">App icons @if($store) · {{ $store->name }} @endif</h4>
                        <p class="saico-sub">
                            Toggle an icon <strong>on</strong> to make it available in this store's app.
                            Toggle it <strong>off</strong> to remove it.
                        </p>
                    </div>
                    <a href="{{ route('admin.store.index') }}" class="saico-back">
                        <i class="mdi mdi-arrow-left"></i>
                        <span>Back</span>
                    </a>
                </div>

                @if($message = Session::get('success'))
                    <div class="saico-alert saico-alert--ok">
                        <i class="mdi mdi-check-circle-outline"></i>
                        <span>{{ $message }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="saico-alert saico-alert--err">
                        <i class="mdi mdi-alert-circle-outline"></i>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- (2026-12-01) grouped by the icon's menu (its parameters); "All on / All off" per menu --}}
                <div class="saico-tools">
                    <input type="search" id="saicoFind" placeholder="Search icons…" autocomplete="off">
                    <span class="saico-count">{{ count($assigned) }} of {{ $appIcons->count() }} on
                        <button type="button" class="saico-mini saico-new" style="margin-left:10px">+ New icon</button></span>
                </div>
                @forelse($groups as $module => $icons)
                    @php $on = $icons->filter(fn ($i) => in_array((int) $i->id, $assigned, true))->count(); @endphp
                    <div class="saico-mod" data-mod>
                        <div class="saico-mod__h">
                            <h5>{{ $module }} <small>{{ $on }} / {{ $icons->count() }} on</small></h5>
                            <span class="saico-mod__act">
                                <button type="button" class="saico-mini" data-all="1">All on</button>
                                <button type="button" class="saico-mini" data-all="0">All off</button>
                            </span>
                        </div>
                        <div class="saico-list">
                            @foreach($icons as $icon)
                                <div class="saico-row" data-name="{{ strtolower($icon->name . ' ' . $icon->parameters) }}">
                                    <div class="saico-row__text">
                                        <span class="saico-row__title">{{ $icon->name }}</span>

                                    </div>
                                    <button type="button" class="saico-ed" title="Change this icon"
                                        data-id="{{ $icon->id }}" data-name="{{ $icon->name }}" data-menu="{{ $icon->parameters }}"
                                        data-url="{{ $icon->url }}" data-icon="{{ $icon->icon }}" data-image="{{ $icon->image }}">✎</button>
                                    <label class="saico-switch">
                                        <input type="checkbox"
                                               class="saico-toggle"
                                               data-id="{{ $icon->id }}"
                                               data-url="{{ route('admin.store_app_icons.toggle', $storeId) }}"
                                               {{ in_array((int) $icon->id, $assigned, true) ? 'checked' : '' }}>
                                        <span class="saico-switch__track">
                                            <span class="saico-switch__thumb"></span>
                                        </span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="saico-empty">No app icons found.</div>
                @endforelse

            </div>
        </div>
    </div>
</div>

{{-- (2026-12-01) add / change an app icon (shared by every company) --}}
<div class="saico-modal" id="saicoModal" style="display:none;--saico-primary:#4f46e5;--saico-border:#e5e7eb;--saico-ink:#1f2330">
  <form class="saico-dlg" method="POST" action="{{ route('admin.app_icons.save') }}">
    @csrf
    <input type="hidden" name="id" id="aiId">
    <input type="hidden" name="store_id" value="{{ $storeId }}">
    <h5 id="aiTitle">New app icon</h5>
    <div class="saico-f"><label>Name</label><input type="text" name="name" id="aiName" required maxlength="120"></div>
    <div class="saico-f"><label>Menu (app screen)</label>
      <select name="parameters" id="aiMenu" required>@foreach($menus as $m)<option value="{{ $m }}">{{ $m }}</option>@endforeach</select></div>
    <div class="saico-2">
      <div class="saico-f"><label>Address (url)</label><input type="text" name="url" id="aiUrl" maxlength="255"></div>
      <div class="saico-f"><label>Icon</label><input type="text" name="icon" id="aiIcon" maxlength="255"></div>
    </div>
    <div class="saico-f"><label>Image</label><input type="text" name="image" id="aiImage" maxlength="255"></div>
    <p class="saico-warn">Icons are shared by all companies. The address, icon and image must be ones the mobile app knows; changing the menu moves the icon to that app screen for every company.</p>
    <div class="saico-act"><button type="button" class="saico-mini" id="aiCancel">Cancel</button><button type="submit" class="saico-mini pri">Save icon</button></div>
  </form>
</div>

<style>
    .saico-ed { border:0; background:transparent; color:#9ca3af; font-size:1rem; cursor:pointer; padding:0 6px; margin-left:auto; margin-right:6px; }
    .saico-ed:hover { color: var(--saico-primary); }
    .saico-modal { position:fixed; inset:0; background:rgba(17,24,39,.45); z-index:2000; display:flex; align-items:center; justify-content:center; padding:16px; }
    .saico-dlg { background:#fff; border-radius:14px; width:100%; max-width:480px; padding:20px 22px; box-shadow:0 20px 50px rgba(0,0,0,.25); }
    .saico-dlg h5 { margin:0 0 14px; font-weight:800; }
    .saico-f { margin-bottom:10px; }
    .saico-f label { display:block; font-size:.76rem; font-weight:700; color:#374151; margin-bottom:3px; }
    .saico-f input, .saico-f select { width:100%; height:36px; border:1px solid #dfe3ec; border-radius:9px; padding:0 10px; background:#fff; box-sizing:border-box; }
    .saico-2 { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
    .saico-warn { font-size:.76rem; color:#92400e; background:#fffbeb; border:1px solid #fde68a; border-radius:9px; padding:8px 10px; }
    .saico-act { display:flex; justify-content:flex-end; gap:8px; }
    .saico-mini.pri { background: var(--saico-primary); border-color: var(--saico-primary); color:#fff; }
    .saico-tools { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:1rem 1.75rem 0; }
    .saico-tools input { flex:0 1 320px; padding:.5rem .8rem; border:1px solid var(--saico-border); border-radius:9px; outline:none; }
    .saico-tools input:focus { border-color: var(--saico-primary); }
    .saico-count { color: var(--saico-muted); font-size:.85rem; }
    .saico-mod { padding: .25rem 0 .5rem; border-bottom:1px solid var(--saico-border); }
    .saico-mod:last-child { border-bottom:0; }
    .saico-mod__h { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.75rem 0; }
    .saico-mod__h h5 { margin:0; font-size:.95rem; font-weight:700; }
    .saico-mod__h small { margin-left:8px; font-weight:500; color: var(--saico-muted); font-size:.78rem; }
    .saico-mini { border:1px solid var(--saico-border); background:#fff; border-radius:8px; padding:.25rem .65rem; font-size:.75rem; font-weight:600; color: var(--saico-ink); cursor:pointer; }
    .saico-mini:hover { border-color: var(--saico-primary); color: var(--saico-primary); }
    .saico-page {
        --saico-primary: #4f46e5;
        --saico-primary-dark: #4338ca;
        --saico-ink: #1f2330;
        --saico-muted: #6b7280;
        --saico-border: #e5e7eb;
        --saico-bg-soft: #f8f9fc;
        --saico-danger: #dc2626;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, Helvetica, Arial, sans-serif;
        color: var(--saico-ink);
        width: 100%;
    }

    .saico-card {
        background: #fff;
        border: 1px solid var(--saico-border);
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(16,24,40,.04), 0 8px 24px rgba(16,24,40,.04);
        overflow: hidden;
    }

    /* Header */
    .saico-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.75rem 1.75rem 1.5rem;
        border-bottom: 1px solid var(--saico-border);
    }
    .saico-eyebrow {
        display: block;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--saico-primary);
        margin-bottom: .35rem;
    }
    .saico-title {
        font-size: 1.65rem;
        font-weight: 700;
        line-height: 1.25;
        margin: 0 0 .5rem 0;
    }
    .saico-sub {
        font-size: .88rem;
        color: var(--saico-muted);
        margin: 0;
        max-width: 640px;
    }
    .saico-back {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        flex-shrink: 0;
        font-size: .85rem;
        font-weight: 600;
        color: var(--saico-ink);
        background: #fff;
        border: 1px solid var(--saico-border);
        border-radius: 8px;
        padding: .5rem .9rem;
        text-decoration: none;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .saico-back:hover { background: var(--saico-bg-soft); border-color: #d1d5db; color: var(--saico-ink); }

    /* Alerts */
    .saico-alert {
        display: flex;
        gap: .6rem;
        align-items: flex-start;
        border-radius: 10px;
        padding: .85rem 1rem;
        margin: 1.5rem 1.75rem 0;
        font-size: .88rem;
    }
    .saico-alert i { font-size: 1.15rem; margin-top: .1rem; }
    .saico-alert ul { margin: 0; padding-left: 1.1rem; }
    .saico-alert--ok  { background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; }
    .saico-alert--err { background: #fef2f2; border: 1px solid #fecaca; color: var(--saico-danger); }

    /* 3-column toggle grid */
    .saico-list {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        margin: 1.5rem 1.75rem 1.75rem;
        border: 1px solid var(--saico-border);
        border-radius: 10px;
        overflow: hidden;
        background: #fff;
    }
    .saico-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding: .9rem 1rem;
        background: #fff;
        min-width: 0;
        transition: background-color .12s ease;
        border-top: 1px solid var(--saico-border);
        border-right: 1px solid var(--saico-border);
    }
    /* first row — no top border (container provides it) */
 /* first row (first 4 cells) — no top border */
.saico-row:nth-child(-n+4) { border-top: none; }

/* every 4th cell is last in its row — no right border
   (plus handles short final rows so no stub line appears) */
.saico-row:nth-child(4n),
.saico-row:nth-child(4n+1):last-child,
.saico-row:nth-child(4n+2):last-child,
.saico-row:nth-child(4n+3):last-child { border-right: none; }

    .saico-row__text {
        display: flex;
        flex-direction: column;
        gap: .15rem;
        min-width: 0;
        flex: 1 1 auto;
    }
    .saico-row__title {
        font-size: .92rem;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .saico-row__sub {
        font-size: .78rem;
        color: var(--saico-muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .saico-empty {
        grid-column: 1 / -1;
        padding: 2rem 0;
        text-align: center;
        color: var(--saico-muted);
        font-size: .9rem;
    }

    /* Switch */
    .saico-switch { position: relative; display: inline-block; flex-shrink: 0; cursor: pointer; }
    .saico-switch input {
        position: absolute; opacity: 0; width: 100%; height: 100%;
        margin: 0; cursor: pointer;
    }
    .saico-switch__track {
        display: block;
        width: 2.6rem;
        height: 1.45rem;
        background: #d1d5db;
        border-radius: 999px;
        transition: background-color .18s ease, opacity .18s ease;
    }
    .saico-switch__thumb {
        position: absolute;
        top: .16rem;
        left: .16rem;
        width: 1.13rem;
        height: 1.13rem;
        background: #fff;
        border-radius: 50%;
        box-shadow: 0 1px 2px rgba(0,0,0,.25);
        transition: transform .18s ease;
    }
    .saico-switch input:checked ~ .saico-switch__track { background: var(--saico-primary); }
    .saico-switch input:checked ~ .saico-switch__track .saico-switch__thumb {
        transform: translateX(1.15rem);
    }
    .saico-switch input:focus-visible ~ .saico-switch__track {
        box-shadow: 0 0 0 3px rgba(79,70,229,.25);
    }
    .saico-switch input:disabled ~ .saico-switch__track { opacity: .55; }

    /* ---- Responsive ---- */

   /* Tablet: 2 per row */
@media (max-width: 991px) {
    .saico-list { grid-template-columns: repeat(2, minmax(0, 1fr)); }

    /* reset 4-col edge rules, apply 2-col */
    .saico-row:nth-child(n) {
        border-top: 1px solid var(--saico-border);
        border-right: 1px solid var(--saico-border);
    }
    .saico-row:nth-child(-n+2) { border-top: none; }
    .saico-row:nth-child(2n)   { border-right: none; }
}

/* Mobile: 1 per row */
@media (max-width: 640px) {
    .saico-header { flex-direction: column; padding: 1.25rem; }
    .saico-alert  { margin: 1.25rem 1.25rem 0; }

    .saico-list {
        grid-template-columns: 1fr;
        margin: 1.25rem;
    }
    .saico-row:nth-child(n) {
        border-top: 1px solid var(--saico-border);
        border-right: none;
    }
    .saico-row:first-child { border-top: none; }
}
</style>
@endsection

@section('script')
<script>
$(function () {

    var CSRF = '{{ csrf_token() }}';

    $('.saico-toggle').on('change', function () {

        var $cb    = $(this);
        var url    = $cb.data('url');
        var iconId = $cb.data('id');
        var status = $cb.is(':checked') ? 1 : 0;

        $cb.prop('disabled', true);

        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: {
                _token: CSRF,
                app_icons_id: iconId,
                status: status
            }
        })
        .done(function (res) {
            $cb.prop('disabled', false);
            if (typeof res.state !== 'undefined') {
                $cb.prop('checked', res.state);
            }
        })
        .fail(function (xhr) {
            $cb.prop('disabled', false);
            $cb.prop('checked', !$cb.is(':checked'));

            var msg = 'Something went wrong. Please try again.';
            if (xhr.responseJSON && xhr.responseJSON.errors) {
                msg = Object.values(xhr.responseJSON.errors)[0][0];
            } else if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            alert(msg);
        });
    });

    // (2026-12-01) All on / All off for one module: flips only the icons that differ, one request each
    $('.saico-mini').on('click', function () {
        var want = $(this).data('all') == 1;
        $(this).closest('[data-mod]').find('.saico-toggle').each(function () {
            if ($(this).is(':checked') !== want && $(this).closest('.saico-row').is(':visible')) $(this).prop('checked', want).trigger('change');
        });
    });
    // add / change an icon
    function aiOpen(d) {
        $('#aiId').val(d.id || ''); $('#aiName').val(d.name || ''); $('#aiUrl').val(d.url || ''); $('#aiIcon').val(d.icon || ''); $('#aiImage').val(d.image || '');
        if (d.menu) $('#aiMenu').val(d.menu);
        $('#aiTitle').text(d.id ? 'Change app icon' : 'New app icon');
        $('#saicoModal').css('display', 'flex'); $('#aiName').trigger('focus');
    }
    $('.saico-ed').on('click', function () { var b = this; aiOpen({ id: b.getAttribute('data-id'), name: b.getAttribute('data-name'), menu: b.getAttribute('data-menu'), url: b.getAttribute('data-url'), icon: b.getAttribute('data-icon'), image: b.getAttribute('data-image') }); });
    $('.saico-new').on('click', function () { aiOpen({}); });
    $('#aiCancel').on('click', function () { $('#saicoModal').hide(); });
    $('#saicoModal').on('click', function (e) { if (e.target === this) $(this).hide(); });
    // search: hide icons and modules that do not match
    $('#saicoFind').on('input', function () {
        var q = this.value.trim().toLowerCase();
        $('[data-mod]').each(function () {
            var any = false;
            $(this).find('.saico-row').each(function () { var hit = !q || String($(this).attr('data-name')).indexOf(q) >= 0; $(this).toggle(hit); any = any || hit; });
            $(this).toggle(any);
        });
    });

});
</script>
@endsection