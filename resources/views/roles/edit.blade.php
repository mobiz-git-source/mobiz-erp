@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .required:after {
        content: " *";
        color: red;
    }

    /* COA-style toggle switch (scoped) */
    .coa-switch {
        position: relative;
        display: inline-block;
        flex-shrink: 0;
        cursor: pointer;
        vertical-align: middle;
    }
    .coa-switch input[type="checkbox"] {
        position: absolute;
        opacity: 0;
        width: 100%;
        height: 100%;
        margin: 0;
        cursor: pointer;
    }
    .coa-switch__track {
        display: block;
        width: 2.6rem;
        height: 1.45rem;
        background: #d1d5db;
        border-radius: 999px;
        transition: background-color .18s ease;
    }
    .coa-switch__thumb {
        position: absolute;
        top: 0.16rem;
        left: 0.16rem;
        width: 1.13rem;
        height: 1.13rem;
        background: #fff;
        border-radius: 50%;
        box-shadow: 0 1px 2px rgba(0,0,0,0.25);
        transition: transform .18s ease;
    }
    .coa-switch input[type="checkbox"]:checked ~ .coa-switch__track {
        background: #4f46e5;
    }
    .coa-switch input[type="checkbox"]:checked ~ .coa-switch__track .coa-switch__thumb {
        transform: translateX(1.15rem);
    }
    .coa-switch input[type="checkbox"]:focus-visible ~ .coa-switch__track {
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.25);
    }

    /* 2-column permission grid */
    .perm-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem 1.5rem;
    }
    .perm-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.65rem 0.9rem;
        border: 1px solid #e5e7eb;
        border-radius: 9px;
        background: #fff;
    }
    .perm-item__label {
        font-size: 0.9rem;
        font-weight: 600;
        color: #1f2330;
        margin: 0;
    }
    @media (max-width: 767px) {
        .perm-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Role</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('role.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    <div class="row">
                        <br>
                    </div>

                    <div class="col-xl-12 col-md-12 col-sm-12 col-12">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>

                    <form class="form-sample" action="{{ route('role.update', $rol->id) }}" method="post">
                        @csrf
                        @method('PUT')
   <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                        {{-- Section 1: Role details --}}
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group row">
                                    <label class="col-sm-2 col-form-label required">Role Name</label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control" placeholder="Role Name" name="name" required="true" value="{{ old('name', $rol->name) }}" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Section 2: Permissions (2-column grid) --}}
                        <div class="row">
                            <div class="col-md-12">
                                <label class="col-form-label" style="font-weight:600;">Permissions</label>

                                <div class="perm-grid">

                                    <div class="perm-item">
                                        <label class="perm-item__label" for="is_admin">Is Admin</label>
                                        <label class="coa-switch">
                                            <input type="hidden" name="is_admin" value="0">
                                            <input type="checkbox" name="is_admin" value="1" id="is_admin"
                                                {{ old('is_admin', $rol->is_admin) ? 'checked' : '' }}>
                                            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
                                        </label>
                                    </div>

                                    <div class="perm-item">
                                        <label class="perm-item__label" for="is_operations_manager">Is Operations Manager</label>
                                        <label class="coa-switch">
                                            <input type="hidden" name="is_operations_manager" value="0">
                                            <input type="checkbox" name="is_operations_manager" value="1" id="is_operations_manager"
                                                {{ old('is_operations_manager', $rol->is_operations_manager) ? 'checked' : '' }}>
                                            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
                                        </label>
                                    </div>

                                    <div class="perm-item">
                                        <label class="perm-item__label" for="is_operations_executive">Is Operations Executive</label>
                                        <label class="coa-switch">
                                            <input type="hidden" name="is_operations_executive" value="0">
                                            <input type="checkbox" name="is_operations_executive" value="1" id="is_operations_executive"
                                                {{ old('is_operations_executive', $rol->is_operations_executive) ? 'checked' : '' }}>
                                            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
                                        </label>
                                    </div>

                                    <div class="perm-item">
                                        <label class="perm-item__label" for="is_marketing_manager">Is Marketing Manager</label>
                                        <label class="coa-switch">
                                            <input type="hidden" name="is_marketing_manager" value="0">
                                            <input type="checkbox" name="is_marketing_manager" value="1" id="is_marketing_manager"
                                                {{ old('is_marketing_manager', $rol->is_marketing_manager) ? 'checked' : '' }}>
                                            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
                                        </label>
                                    </div>

                                    <div class="perm-item">
                                        <label class="perm-item__label" for="is_accounts">Is Accounts</label>
                                        <label class="coa-switch">
                                            <input type="hidden" name="is_accounts" value="0">
                                            <input type="checkbox" name="is_accounts" value="1" id="is_accounts"
                                                {{ old('is_accounts', $rol->is_accounts) ? 'checked' : '' }}>
                                            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
                                        </label>
                                    </div>

                                    <div class="perm-item">
                                        <label class="perm-item__label" for="is_sales">Is Sales</label>
                                        <label class="coa-switch">
                                            <input type="hidden" name="is_sales" value="0">
                                            <input type="checkbox" name="is_sales" value="1" id="is_sales"
                                                {{ old('is_sales', $rol->is_sales) ? 'checked' : '' }}>
                                            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
                                        </label>
                                    </div>

                                    <div class="perm-item">
                                        <label class="perm-item__label" for="is_management">Is Management</label>
                                        <label class="coa-switch">
                                            <input type="hidden" name="is_management" value="0">
                                            <input type="checkbox" name="is_management" value="1" id="is_management"
                                                {{ old('is_management', $rol->is_management) ? 'checked' : '' }}>
                                            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
                                        </label>
                                    </div>

                                    <div class="perm-item">
                                        <label class="perm-item__label" for="is_production_manager">Is Production Manager</label>
                                        <label class="coa-switch">
                                            <input type="hidden" name="is_production_manager" value="0">
                                            <input type="checkbox" name="is_production_manager" value="1" id="is_production_manager"
                                                {{ old('is_production_manager', $rol->is_production_manager) ? 'checked' : '' }}>
                                            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
                                        </label>
                                    </div>

                                </div>
                            </div>
                        </div>
<br>
                        <div class="submitbutton">
                            <button type="submit" class="btn btn-primary mb-2 submit">
                                Update <i class="fas fa-save"></i>
                            </button>
                            <a href="{{ route('role.index') }}" class="btn btn-secondary mb-2">
                                Cancel <i class="fas fa-times"></i>
                            </a>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function() {
        $('input').attr('autocomplete', 'off');
    });
</script>
@endsection