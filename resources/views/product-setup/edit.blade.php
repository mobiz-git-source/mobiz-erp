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
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit product type</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('productsetup.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

                  
          @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <strong>Validation Error!</strong>
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <strong>Error!</strong> {{ session('error') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              <strong>Success!</strong> {{ session('success') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

                    <form action="{{ route('productsetup.update', $productsetup->id) }}"
                          method="POST">

                        @csrf
                        @method('PUT')
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <div class="form-row">

                            <div class="form-group col-md-4">

                                <label class="required">
                                    Name
                                </label>

                                <input type="text"
                                       name="name"
                                       class="form-control"
                                       value="{{ old('name', $productsetup->name) }}"
                                       readonly
                                       style="background-color: #e9ecef; cursor: not-allowed;">

                                <small class="text-muted">Name is read-only and cannot be changed</small>

                            </div>

                            <div class="form-group col-md-4">

                                <label>
                                    Inventory GL
                                </label>

                                <select name="inventory_gl_id"
                                        class="form-control select2">

                                    <option value="">
                                        -- Select Account --
                                    </option>

                                    @foreach($inventoryAccounts as $account)
                                        <option value="{{ $account->id }}"
                                            {{ old('inventory_gl_id', $productsetup->inventory_gl_id) == $account->id ? 'selected' : '' }}>
                                            {{ $account->name }}
                                        </option>
                                    @endforeach

                                </select>

                            </div>

                            <div class="form-group col-md-4">

                                <label>
                                    COGS GL
                                </label>

                                <select name="cogs_gl_id"
                                        class="form-control select2">

                                    <option value="">
                                        -- Select Account --
                                    </option>

                                    @foreach($cogsgl as $account)
                                        <option value="{{ $account->id }}"
                                            {{ old('cogs_gl_id', $productsetup->cogs_gl_id) == $account->id ? 'selected' : '' }}>
                                            {{ $account->name }}
                                        </option>
                                    @endforeach

                                </select>

                            </div>

                        </div>


                        <div class="form-row">

                            <div class="form-group col-md-3">

                                <label>
                                    COGS Required
                                </label>

                                <select name="cogs_required"
                                        class="form-control">

                                    <option value="1"
                                        {{ old('cogs_required', $productsetup->cogs_required) == 1 ? 'selected' : '' }}>
                                        Yes
                                    </option>

                                    <option value="0"
                                        {{ old('cogs_required', $productsetup->cogs_required) == 0 ? 'selected' : '' }}>
                                        No
                                    </option>

                                </select>

                            </div>


                            <div class="form-group col-md-3">

                                <label>
                                    Inventory Required
                                </label>

                                <select name="inventory_required"
                                        class="form-control">

                                    <option value="1"
                                        {{ old('inventory_required', $productsetup->inventory_required) == 1 ? 'selected' : '' }}>
                                        Yes
                                    </option>

                                    <option value="0"
                                        {{ old('inventory_required', $productsetup->inventory_required) == 0 ? 'selected' : '' }}>
                                        No
                                    </option>

                                </select>

                            </div>


                            <div class="form-group col-md-3">

                                <label>
                                    Sellable
                                </label>

                                <select name="sellable"
                                        class="form-control">

                                    <option value="1"
                                        {{ old('sellable', $productsetup->sellable) == 1 ? 'selected' : '' }}>
                                        Yes
                                    </option>

                                    <option value="0"
                                        {{ old('sellable', $productsetup->sellable) == 0 ? 'selected' : '' }}>
                                        No
                                    </option>

                                </select>

                            </div>


                            <div class="form-group col-md-3">

                                <label>
                                    Status
                                </label>

                                <select name="is_active"
                                        class="form-control">

                                    <option value="1"
                                        {{ old('is_active', $productsetup->is_active) == 1 ? 'selected' : '' }}>
                                        Active
                                    </option>

                                    <option value="0"
                                        {{ old('is_active', $productsetup->is_active) == 0 ? 'selected' : '' }}>
                                        Inactive
                                    </option>

                                </select>

                            </div>

                             <div class="form-group col-md-3">
        <label>Inventory Scrap Sales GL</label>
        <select name="scrap_sales_gl_id" class="form-control select2">
            <option value="">-- Select Account --</option>
            @foreach($scrapSalesAccounts as $account)
                <option value="{{ $account->id }}"
                    {{ old('scrap_sales_gl_id', $productsetup->scrap_sales_gl_id) == $account->id ? 'selected' : '' }}>
                    {{ $account->name }}
                </option>
            @endforeach
        </select>
    </div>

                        </div>

                        <button type="submit"
                                class="btn btn-primary mt-3">

                            Update

                        </button>

                        <a href="{{ route('productsetup.index') }}"
                           class="btn btn-secondary mt-3">

                            Cancel

                        </a>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

{{-- (2026-11-25) the accounts a type needs are required on the form (the server checks the same) --}}
<script>
(function () {
  var f = document.querySelector('select[name="inventory_required"]') && document.querySelector('select[name="inventory_required"]').form;
  if (!f) return;
  var inv = f.querySelector('[name="inventory_required"]'), cogsR = f.querySelector('[name="cogs_required"]');
  var invGl = f.querySelector('[name="inventory_gl_id"]'), cogsGl = f.querySelector('[name="cogs_gl_id"]');
  var goods = @json(\App\Http\Controllers\MobizErpController::PRODUCT_TYPES);
  function typeName() { var n = f.querySelector('[name="name"]'); return n ? n.value : ''; }
  function note(sel, text) {
    if (!sel) return;
    var id = sel.name + '_need', el = document.getElementById(id);
    if (!el) { el = document.createElement('small'); el.id = id; el.style.cssText = 'display:block;color:#b4192b;font-weight:600;margin-top:3px'; sel.parentNode.appendChild(el); }
    el.textContent = text || '';
  }
  function sync() {
    var needInv = inv && inv.value === '1';
    var needCogs = (cogsR && cogsR.value === '1') || (!needInv && goods.indexOf(typeName()) >= 0);
    if (invGl) { invGl.required = needInv; note(invGl, needInv && !invGl.value ? 'Required: Inventory Required is Yes' : ''); }
    if (cogsGl) {
      cogsGl.required = needCogs;
      note(cogsGl, needCogs && !cogsGl.value ? (cogsR && cogsR.value === '1' ? 'Required: COGS Required is Yes' : 'Required: purchases of a type not kept in stock are posted here') : '');
    }
  }
  [inv, cogsR, invGl, cogsGl, f.querySelector('[name="name"]')].forEach(function (el) { if (el) el.addEventListener('change', sync); });
  sync();
})();
</script>
@endsection

<script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Initialize Select2
        $('.select2').select2({
            placeholder: "Select GL",
            allowClear: true
        });
    });
</script>