@extends('layouts.layout')
@section('content')
@include('account_heads._coa-style')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="col-12 grid-margin coa-edit">
            <div class="coa-card">
                <div class="coa-header">
                    <div class="coa-header__text">
                        <span class="coa-eyebrow">Chart of Accounts</span>
                        <h1 class="coa-title">New account</h1>
                        <div class="coa-badges"><span class="coa-badge coa-badge--blue">A posting account takes the type of its group</span></div>
                    </div>
                    <a href="{{ url('account-heads') }}" class="coa-back"><i class="mdi mdi-arrow-left"></i><span>Back</span></a>
                </div>

                @if ($errors->any())
                    <div class="coa-alert"><i class="mdi mdi-alert-circle-outline"></i><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif

                <form class="coa-form" action="{{ url('account-heads-store') }}" method="post" id="coaForm">
                    {{ csrf_field() }}
                    <input type="hidden" name="idempotency_token" value="{{ \Str::uuid() }}">

                    <div class="coa-section">
                        <div class="coa-section__head"><i class="mdi mdi-file-document-outline"></i><span>Basic details</span></div>
                        <div class="coa-grid">
                            <div class="coa-field">
                                <label class="coa-label coa-label--required" for="codeInput">Code</label>
                                <input type="text" class="coa-input" id="codeInput" name="code" placeholder="e.g. 2105" inputmode="numeric" value="{{ old('code') }}" required>
                            </div>
                            <div class="coa-field">
                                <label class="coa-label coa-label--required" for="nameInput">Name</label>
                                <input type="text" class="coa-input" id="nameInput" name="name" placeholder="Account name" value="{{ old('name') }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="coa-section">
                        <div class="coa-section__head"><i class="mdi mdi-sitemap-outline"></i><span>Classification</span></div>
                        <div class="coa-grid">
                            <div class="coa-field">
                                <label class="coa-label coa-label--required" for="classification">Classification</label>
                                <select class="coa-input coa-select" name="classification" id="classification" required>
                                    <option value="Normal" {{ old('classification', 'Normal') === 'Normal' ? 'selected' : '' }}>Normal (posting account)</option>
                                    <option value="Group" {{ old('classification') === 'Group' ? 'selected' : '' }}>Group</option>
                                </select>
                            </div>

                            <div class="coa-field" id="groupField">
                                <label class="coa-label coa-label--required" for="parentGroup">Group</label>
                                <select class="coa-input coa-select select2" name="parent_id" id="parentGroup">
                                    <option value="">-- Select group --</option>
                                    @foreach($groupAccounts as $group)
                                        <option value="{{ $group->id }}" data-type="{{ $group->account_type }}" {{ (string) old('parent_id') === (string) $group->id ? 'selected' : '' }}>{{ $group->Code }} - {{ $group->name }} ({{ $group->account_type }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="coa-field">
                                <label class="coa-label coa-label--required" for="accountType">Account type</label>
                                <select class="coa-input coa-select" name="account_type" id="accountType" required>
                                    @foreach(['Asset', 'Liability', 'Equity', 'Revenue', 'Expense'] as $t)
                                        <option value="{{ $t }}" {{ old('account_type') === $t ? 'selected' : '' }}>{{ $t }}</option>
                                    @endforeach
                                </select>
                                <div class="coa-type-note" id="typeNote"></div>
                            </div>

                        </div>
                    </div>

                    <div class="coa-footer">
                        <a href="{{ url('account-heads') }}" class="coa-btn coa-btn--ghost">Cancel</a>
                        <button type="submit" class="coa-btn coa-btn--primary" id="coaSave"><i class="mdi mdi-content-save"></i> Save account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    $('.select2').select2({ width: '100%', placeholder: 'Select an option', allowClear: true });

    var cls = $('#classification'), group = $('#parentGroup'), typeSel = $('#accountType'), note = $('#typeNote');
    function groupType() { return $('#parentGroup option:selected').data('type') || ''; }
    function checkType() {
        if (cls.val() !== 'Normal' || !groupType()) { note.text(cls.val() === 'Group' ? 'Accounts added under this group must have this type.' : '').removeClass('bad'); return; }
        if (typeSel.val() === groupType()) note.text('Same type as its group.').removeClass('bad');
        else note.text('Must be ' + groupType() + ' — the type of the selected group.').addClass('bad');
    }
    function toggle() {
        var normal = cls.val() === 'Normal';
        $('#groupField').toggle(normal);
        group.prop('required', normal);
        if (!normal) { group.val(null).trigger('change.select2'); }
        checkType();
    }
    group.on('change', function () { if (groupType()) typeSel.val(groupType()); checkType(); });
    typeSel.on('change', checkType);
    cls.on('change', toggle);
    toggle();

    document.getElementById('coaForm').addEventListener('submit', function (e) {
        if (cls.val() === 'Normal' && groupType() && typeSel.val() !== groupType()) {
            e.preventDefault(); checkType(); typeSel.focus(); return;
        }
        document.getElementById('coaSave').disabled = true;
    });
});
</script>
@endsection
