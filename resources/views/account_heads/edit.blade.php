@extends('layouts.layout')
@section('content')
{{-- (2026-11-17) the page style comes first: it used to be at the end, so the form showed unstyled until the whole page had loaded --}}
@include('account_heads._coa-style')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="col-12 grid-margin coa-edit">

            {{-- Form Card --}}
            <div class="coa-card">

                {{-- Header --}}
                <div class="coa-header">
                    <div class="coa-header__text">
                        <span class="coa-eyebrow">Chart of Accounts</span>
                        <h1 class="coa-title">
                            {{ $accountHead->name ?? 'Edit Account' }}
                            <span class="coa-code-tag">{{ $accountHead->Code }}</span>
                        </h1>
                        <div class="coa-badges">
                            <span class="coa-pill {{ $accountHead->account_type }}">{{ $accountHead->account_type }}</span>
                            <span class="coa-badge coa-badge--{{ old('classification', $accountHead->classification) == 'Normal' ? 'blue' : 'violet' }}">
                                {{ old('classification', $accountHead->classification) }}
                            </span>
                            @if($hasTransactions)
                                <span class="coa-badge coa-badge--amber">
                                    <i class="mdi mdi-lock-outline"></i> Has transactions &mdash; classification locked
                                </span>
                            @endif
                        </div>
                    </div>
                    <a href="{{ url('account-heads') }}" class="coa-back" aria-label="Back to Chart of Accounts">
                        <i class="mdi mdi-arrow-left"></i>
                        <span>Back</span>
                    </a>
                </div>

                @if(!empty($typeIssue))
                    <div class="coa-warn"><i class="mdi mdi-alert-outline"></i><div><b>Type mismatch:</b> {{ $typeIssue }}</div></div>
                @endif

                @if ($errors->any())
                    <div class="coa-alert">
                        <i class="mdi mdi-alert-circle-outline"></i>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form class="coa-form" action="{{ url('account-heads-update') }}" method="post">
                    {{ csrf_field() }}
                    <input type="hidden" name="id" value="{{ $accountHead->id }}">
<input type="hidden" name="idempotency_token" value="{{ \Str::uuid() }}">

                    {{-- Section: Basic Details --}}
                    <div class="coa-section">
                        <div class="coa-section__head">
                            <i class="mdi mdi-file-document-outline"></i>
                            <span>Basic details</span>
                        </div>
                        <div class="coa-grid">
                            <div class="coa-field">
                                <label class="coa-label coa-label--required" for="codeInput">Code</label>
                                <input type="text" class="coa-input" id="codeInput" placeholder="e.g. 1000" name="code" value="{{ old('code', $accountHead->Code) }}" required />
                            </div>

                            <div class="coa-field">
                                <label class="coa-label coa-label--required" for="nameInput">Name</label>
                                <input type="text" class="coa-input" id="nameInput" placeholder="Account name" name="name" value="{{ old('name', $accountHead->name) }}" required />
                            </div>
                        </div>
                    </div>

                    {{-- Section: Classification --}}
                    <div class="coa-section">
                        <div class="coa-section__head">
                            <i class="mdi mdi-sitemap-outline"></i>
                            <span>Classification</span>
                        </div>
                        <div class="coa-grid">
                            <div class="coa-field">
                                <label class="coa-label coa-label--required" for="accountType">Account type</label>
                                <select class="coa-input coa-select" id="accountType" name="account_type">
                                    <option value="Asset" {{ old('account_type', $accountHead->account_type) == 'Asset' ? 'selected' : '' }}>Asset</option>
                                    <option value="Liability" {{ old('account_type', $accountHead->account_type) == 'Liability' ? 'selected' : '' }}>Liability</option>
                                    <option value="Revenue" {{ old('account_type', $accountHead->account_type) == 'Revenue' ? 'selected' : '' }}>Revenue</option>
                                    <option value="Expense" {{ old('account_type', $accountHead->account_type) == 'Expense' ? 'selected' : '' }}>Expense</option>
                                    <option value="Equity" {{ old('account_type', $accountHead->account_type) == 'Equity' ? 'selected' : '' }}>Equity</option>
                                </select>
                                <div class="coa-type-note" id="typeNote"></div>
                            </div>

                            <div class="coa-field">
                                <label class="coa-label coa-label--required" for="classification">
                                    Classification
                                    @if($hasTransactions)
                                        <i class="mdi mdi-lock-outline coa-label__lock" title="Locked while transactions exist"></i>
                                    @endif
                                </label>
                                <select class="coa-input coa-select" name="classification" id="classification"
                                    {{ $hasTransactions ? 'disabled' : '' }}>
                                    <option value="Group" {{ old('classification', $accountHead->classification) == 'Group' ? 'selected' : '' }}>Group</option>
                                    <option value="Normal" {{ old('classification', $accountHead->classification) == 'Normal' ? 'selected' : '' }}>Normal</option>
                                </select>
                                @if($hasTransactions)
                                    <input type="hidden" name="classification" value="{{ $accountHead->classification }}">
                                @endif
                            </div>

                            {{-- (2026-11-17) Sub type removed: GL roles are the tick-boxes under the account settings --}}
                            <div class="coa-field" id="groupField" style="{{ old('classification', $accountHead->classification) == 'Normal' ? '' : 'display: none;' }}">
                                <label class="coa-label {{ old('classification', $accountHead->classification) == 'Normal' ? 'coa-label--required' : '' }}">Group</label>
                                <select class="coa-input coa-select select2" name="parent_id" id="parentGroup">
                                    <option value="">-- Select Group --</option>
                                    @foreach($groupAccounts as $group)
                                    <option value="{{$group->id}}" data-type="{{ $group->account_type }}" {{ old('parent_id', $accountHead->parent_id) == $group->id ? 'selected' : '' }}>
                                        {{$group->Code}} - {{$group->name}} ({{ $group->account_type }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                        </div>
                    </div>

                    {{-- Section: Normal Account Options --}}
                    <div class="coa-section" id="normalFields" style="{{ old('classification', $accountHead->classification) == 'Normal' ? '' : 'display: none;' }}">
                        <div class="coa-section__head">
                            <i class="mdi mdi-toggle-switch-outline"></i>
                            <span>Normal account permissions</span>
                        </div>

                       <div class="coa-permlist">
    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Supplier CN allowed</span>
            <span class="coa-permrow__sub">Allow credit notes to be issued to suppliers</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="supplier_cn_allowed" value="0">
            <input type="checkbox" name="supplier_cn_allowed" value="1"
                id="supplierCnAllowed"
                {{ old('supplier_cn_allowed', $accountHead->supplier_cn_allowed ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Supplier DN allowed</span>
            <span class="coa-permrow__sub">Allow debit notes to be issued to suppliers</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="supplier_dn_allowed" value="0">
            <input type="checkbox" name="supplier_dn_allowed" value="1"
                id="supplierDnAllowed"
                {{ old('supplier_dn_allowed', $accountHead->supplier_dn_allowed ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Customer CN allowed</span>
            <span class="coa-permrow__sub">Allow credit notes to be issued to customers</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="customer_cn_allowed" value="0">
            <input type="checkbox" name="customer_cn_allowed" value="1"
                id="customerCnAllowed"
                {{ old('customer_cn_allowed', $accountHead->customer_cn_allowed ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Customer DN allowed</span>
            <span class="coa-permrow__sub">Allow debit notes to be issued to customers</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="customer_dn_allowed" value="0">
            <input type="checkbox" name="customer_dn_allowed" value="1"
                id="customerDnAllowed"
                {{ old('customer_dn_allowed', $accountHead->customer_dn_allowed ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Is Advance from Customer Account</span>
            <span class="coa-permrow__sub">Advance from Customer liability account, used for Customer Refund postings. Only one account per store can be set.</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="is_customer_advance" value="0">
            <input type="checkbox" name="is_customer_advance" value="1"
                id="customerAdvanceAllowed"
                {{ old('is_customer_advance', $accountHead->is_customer_advance ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Is Advance to Supplier Account</span>
            <span class="coa-permrow__sub">Advance to Supplier asset account, used for Supplier advance payment postings. Only one account per store can be set.</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="is_supplier_advance" value="0">
            <input type="checkbox" name="is_supplier_advance" value="1"
                id="supplierAdvanceAllowed"
                {{ old('is_supplier_advance', $accountHead->is_supplier_advance ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    {{-- === Rows 7–12 (previously the permgrid) — now merged into the same list === --}}

    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Is Employee Receivable Account</span>
            <span class="coa-permrow__sub">Employee receivable asset account used for employee advance / loan postings. Only one account per store can be set.</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="is_emp_receivable" value="0">
            <input type="checkbox" name="is_emp_receivable" value="1"
                id="empReceivableAllowed"
                {{ old('is_emp_receivable', $accountHead->is_emp_receivable ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Is Employee Discount Account</span>
            <span class="coa-permrow__sub">Employee discount account used for employee discount postings. Only one account per store can be set.</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="is_emp_discount" value="0">
            <input type="checkbox" name="is_emp_discount" value="1"
                id="empDiscountAllowed"
                {{ old('is_emp_discount', $accountHead->is_emp_discount ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Is Employee Sales Deduction Account</span>
            <span class="coa-permrow__sub">Employee sales deduction account used for employee sales deduction postings. Only one account per store can be set.</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="is_emp_sales_deduction" value="0">
            <input type="checkbox" name="is_emp_sales_deduction" value="1"
                id="empSalesDeductionAllowed"
                {{ old('is_emp_sales_deduction', $accountHead->is_emp_sales_deduction ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    {{-- === NEW: Salary Advance Clearing === --}}
    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Is Salary Advance Clearing Account</span>
            <span class="coa-permrow__sub">Salary advance clearing account used for clearing salary advance postings. Only one account per store can be set.</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="is_salary_advance_clearing" value="0">
            <input type="checkbox" name="is_salary_advance_clearing" value="1"
                id="salaryAdvanceClearingAllowed"
                {{ old('is_salary_advance_clearing', $accountHead->is_salary_advance_clearing ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Is Sales Discount Account</span>
            <span class="coa-permrow__sub">Sales discount account used for sales discount postings. Only one account per store can be set.</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="is_sales_discount" value="0">
            <input type="checkbox" name="is_sales_discount" value="1"
                id="salesDiscountAllowed"
                {{ old('is_sales_discount', $accountHead->is_sales_discount ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Is Purchase Discount Account</span>
            <span class="coa-permrow__sub">Purchase discount account used for purchase discount postings. Only one account per store can be set.</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="is_purchase_discount" value="0">
            <input type="checkbox" name="is_purchase_discount" value="1"
                id="purchaseDiscountAllowed"
                {{ old('is_purchase_discount', $accountHead->is_purchase_discount ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    <div class="coa-permrow">
        <div class="coa-permrow__text">
            <span class="coa-permrow__title">Is Round Off Account</span>
            <span class="coa-permrow__sub">Round Off account used for Round Off postings. Only one account per store can be set.</span>
        </div>
        <label class="coa-switch">
            <input type="hidden" name="is_round_off" value="0">
            <input type="checkbox" name="is_round_off" value="1"
                id="roundOff"
                {{ old('is_round_off', $accountHead->is_round_off ?? 0) ? 'checked' : '' }}>
            <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
        </label>
    </div>

    <!-- <div class="coa-permrow">
    <div class="coa-permrow__text">
        <span class="coa-permrow__title">Is Scrap Sales Account</span>
        <span class="coa-permrow__sub">Scrap sales account used for scrap sale postings. Only one account per store can be set.</span>
    </div>
    <label class="coa-switch">
        <input type="hidden" name="is_scrap_sales" value="0">
        <input type="checkbox" name="is_scrap_sales" value="1"
            id="isScrapSales"
            {{ old('is_scrap_sales', $accountHead->is_scrap_sales ?? 0) ? 'checked' : '' }}>
        <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
    </label>
</div> -->

<div class="coa-permrow">
    <div class="coa-permrow__text">
        <span class="coa-permrow__title">Is Inventory Write-Off Account</span>
        <span class="coa-permrow__sub">Inventory write-off account used for inventory write-off postings. Only one account per store can be set.</span>
    </div>
    <label class="coa-switch">
        <input type="hidden" name="is_inventory_write_off" value="0">
        <input type="checkbox" name="is_inventory_write_off" value="1"
            id="isInventoryWriteOff"
            {{ old('is_inventory_write_off', $accountHead->is_inventory_write_off ?? 0) ? 'checked' : '' }}>
        <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
    </label>
</div>
<div class="coa-permrow">
    <div class="coa-permrow__text">
        <span class="coa-permrow__title">Is Bank Account</span>
        <!-- <span class="coa-permrow__sub">Marks this Normal account as a bank GL. Multiple accounts per store may be flagged — one per real bank account. Not unique.</span> -->
    </div>
    <label class="coa-switch">
        <input type="hidden" name="is_bank" value="0">
        <input type="checkbox" name="is_bank" value="1"
            id="isBank"
            {{ old('is_bank', $accountHead->is_bank ?? 0) ? 'checked' : '' }}>
        <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
    </label>
</div>
<div class="coa-permrow">
    <div class="coa-permrow__text">
        <span class="coa-permrow__title">Is PDC Receivable Account</span>
        <span class="coa-permrow__sub">Post-dated cheque receivable account, used for customer PDC postings. Only one account per store can be set.</span>
    </div>
    <label class="coa-switch">
        <input type="hidden" name="is_pdc_receivable" value="0">
        <input type="checkbox" name="is_pdc_receivable" value="1"
            id="isPdcReceivable"
            {{ old('is_pdc_receivable', $accountHead->is_pdc_receivable ?? 0) ? 'checked' : '' }}>
        <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
    </label>
</div>
{{-- (2026-11-17) GL roles that used to be found by the sub type --}}
<div class="coa-permrow">
    <div class="coa-permrow__text">
        <span class="coa-permrow__title">Is Card Clearing Account</span>
        <span class="coa-permrow__sub">Card receipts and POS card sales are posted here until the bank settles them. Only one account per store can be set.</span>
        @error('is_card_clearing')<span class="coa-permrow__sub" style="color:#dc2626">{{ $message }}</span>@enderror
    </div>
    <label class="coa-switch">
        <input type="hidden" name="is_card_clearing" value="0">
        <input type="checkbox" name="is_card_clearing" value="1"
            {{ old('is_card_clearing', $accountHead->is_card_clearing ?? 0) ? 'checked' : '' }}>
        <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
    </label>
</div>
<div class="coa-permrow">
    <div class="coa-permrow__text">
        <span class="coa-permrow__title">Is Rebate Account</span>
        <span class="coa-permrow__sub">Rebates given on receipts and cheque collections. Only one account per store can be set.</span>
        @error('is_rebate')<span class="coa-permrow__sub" style="color:#dc2626">{{ $message }}</span>@enderror
    </div>
    <label class="coa-switch">
        <input type="hidden" name="is_rebate" value="0">
        <input type="checkbox" name="is_rebate" value="1"
            {{ old('is_rebate', $accountHead->is_rebate ?? 0) ? 'checked' : '' }}>
        <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
    </label>
</div>
<div class="coa-permrow">
    <div class="coa-permrow__text">
        <span class="coa-permrow__title">Is Bank Charges Account</span>
        <span class="coa-permrow__sub">Bank charges on bounced cheques, and loan charges and fees. Only one account per store can be set.</span>
        @error('is_bank_charges')<span class="coa-permrow__sub" style="color:#dc2626">{{ $message }}</span>@enderror
    </div>
    <label class="coa-switch">
        <input type="hidden" name="is_bank_charges" value="0">
        <input type="checkbox" name="is_bank_charges" value="1"
            {{ old('is_bank_charges', $accountHead->is_bank_charges ?? 0) ? 'checked' : '' }}>
        <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
    </label>
</div>
<div class="coa-permrow">
    <div class="coa-permrow__text">
        <span class="coa-permrow__title">Is Cost of Goods Purchase Account</span>
        <span class="coa-permrow__sub">Purchases that are not stocked (purchase confirmation). Only one account per store can be set.</span>
        @error('is_cost_of_goods_purchase')<span class="coa-permrow__sub" style="color:#dc2626">{{ $message }}</span>@enderror
    </div>
    <label class="coa-switch">
        <input type="hidden" name="is_cost_of_goods_purchase" value="0">
        <input type="checkbox" name="is_cost_of_goods_purchase" value="1"
            {{ old('is_cost_of_goods_purchase', $accountHead->is_cost_of_goods_purchase ?? 0) ? 'checked' : '' }}>
        <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
    </label>
</div>

<div class="coa-permrow">
    <div class="coa-permrow__text">
        <span class="coa-permrow__title">Is PDC Payable Account</span>
        <span class="coa-permrow__sub">Post-dated cheque payable account, used for supplier PDC postings. Only one account per store can be set.</span>
    </div>
    <label class="coa-switch">
        <input type="hidden" name="is_pdc_payable" value="0">
        <input type="checkbox" name="is_pdc_payable" value="1"
            id="isPdcPayable"
            {{ old('is_pdc_payable', $accountHead->is_pdc_payable ?? 0) ? 'checked' : '' }}>
        <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
    </label>
</div>
</div>
</div>
{{-- Section: Group Account Options --}}
<div class="coa-section" id="groupFields" style="{{ old('classification', $accountHead->classification) == 'Normal' ? 'display: none;' : '' }}">
    <div class="coa-section__head">
        <i class="mdi mdi-folder-account-outline"></i>
        <span>Group account markers</span>
    </div>

    <div class="coa-permlist">
        <div class="coa-permrow">
            <div class="coa-permrow__text">
                <span class="coa-permrow__title">Is Customer Group</span>
                <span class="coa-permrow__sub">Marks this group as the customer group. Only one account per store can be set.</span>
            </div>
            <label class="coa-switch">
                <input type="hidden" name="is_customer_group" value="0">
                <input type="checkbox" name="is_customer_group" value="1"
                    id="isCustomerGroup"
                    {{ old('is_customer_group', $accountHead->is_customer_group ?? 0) ? 'checked' : '' }}>
                <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
            </label>
        </div>

        <div class="coa-permrow">
            <div class="coa-permrow__text">
                <span class="coa-permrow__title">Is Supplier Group</span>
                <span class="coa-permrow__sub">Marks this group as the supplier group. Only one account per store can be set.</span>
            </div>
            <label class="coa-switch">
                <input type="hidden" name="is_supplier_group" value="0">
                <input type="checkbox" name="is_supplier_group" value="1"
                    id="isSupplierGroup"
                    {{ old('is_supplier_group', $accountHead->is_supplier_group ?? 0) ? 'checked' : '' }}>
                <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
            </label>
        </div>

      

        <div class="coa-permrow">
            <div class="coa-permrow__text">
                <span class="coa-permrow__title">Is Salesman Cash Collection</span>
                <span class="coa-permrow__sub">Marks this group as the salesman cash collection group. Only one account per store can be set.</span>
            </div>
            <label class="coa-switch">
                <input type="hidden" name="is_salesman_cash_collection" value="0">
                <input type="checkbox" name="is_salesman_cash_collection" value="1"
                    id="isSalesmanCashCollection"
                    {{ old('is_salesman_cash_collection', $accountHead->is_salesman_cash_collection ?? 0) ? 'checked' : '' }}>
                <span class="coa-switch__track"><span class="coa-switch__thumb"></span></span>
            </label>
        </div>
    </div>
</div>
                    {{-- Footer actions --}}
                    <div class="coa-footer">
                        <a href="{{ url('account-heads') }}" class="coa-btn coa-btn--ghost">Cancel</a>
                        <button type="submit" class="coa-btn coa-btn--primary">
                            <i class="mdi mdi-content-save-outline"></i> Update account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>



<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    $('.select2').select2({
        width: '100%',
        placeholder: "Select an option",
        allowClear: true
    });

    const classificationSelect = $('#classification');
    const groupField        = $('#groupField');
    const normalFields      = $('#normalFields');
    const groupFields       = $('#groupFields');
    const parentGroup       = $('#parentGroup');

    const hasTransactions = {{ $hasTransactions ? 'true' : 'false' }};

    function toggleFields() {
        const isNormal = classificationSelect.val() === 'Normal';

        if (isNormal) {
            // Show parent-group selector, hide group markers
            groupField.show();
            parentGroup.prop('required', true);
            parentGroup.closest('.coa-field').find('label').addClass('coa-label--required');

            normalFields.show();
            groupFields.hide();

            if (!hasTransactions) {
                // Clear group flags when switching to Normal
                $('input[name="is_customer_group"]').prop('checked', false);
                $('input[name="is_supplier_group"]').prop('checked', false);
                // $('input[name="is_bank"]').prop('checked', false);
                $('input[name="is_salesman_cash_collection"]').prop('checked', false);
            }
        } else {
            // Hide parent-group selector, show group markers
            groupField.hide();
            parentGroup.prop('required', false);
            parentGroup.closest('.coa-field').find('label').removeClass('coa-label--required');

            normalFields.hide();
            groupFields.show();

            if (!hasTransactions) {
                parentGroup.val(null).trigger('change');

                // Clear normal-only flags
                $('input[name="supplier_cn_allowed"]').prop('checked', false);
                $('input[name="supplier_dn_allowed"]').prop('checked', false);
                $('input[name="customer_cn_allowed"]').prop('checked', false);
                $('input[name="customer_dn_allowed"]').prop('checked', false);
                $('input[name="is_customer_advance"]').prop('checked', false);
                $('input[name="is_supplier_advance"]').prop('checked', false);
                $('input[name="is_emp_receivable"]').prop('checked', false);
                $('input[name="is_emp_discount"]').prop('checked', false);
                $('input[name="is_sales_discount"]').prop('checked', false);
                $('input[name="is_purchase_discount"]').prop('checked', false);
                $('input[name="is_emp_sales_deduction"]').prop('checked', false);
                $('input[name="is_salary_advance_clearing"]').prop('checked', false);
                $('input[name="is_round_off"]').prop('checked', false);
                $('input[name="is_bank"]').prop('checked', false);
                $('input[name="is_pdc_receivable"]').prop('checked', false);  
                $('input[name="is_pdc_payable"]').prop('checked', false);
            }
        }
    }

    // (2026-11-11) a posting account takes its group's type: picking a group sets it; a different type is flagged
    const typeSel = $('#accountType'), note = $('#typeNote');
    function groupType() { return $('#parentGroup option:selected').data('type') || ''; }
    function checkType() {
        if (classificationSelect.val() !== 'Normal' || !groupType()) { note.text('').removeClass('bad'); return; }
        if (typeSel.val() === groupType()) note.text('Same type as its group.').removeClass('bad');
        else note.text('Must be ' + groupType() + ' — the type of the selected group. Saving will be refused.').addClass('bad');
    }
    parentGroup.on('change', function () { if (groupType()) typeSel.val(groupType()); checkType(); });
    typeSel.on('change', checkType);
    classificationSelect.on('change', checkType);
    checkType();

    toggleFields();

    if (!hasTransactions) {
        classificationSelect.on('change', toggleFields);
    }
});
</script>

@endsection