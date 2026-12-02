@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    .required:after {
        content: " *";
        color: #ef4444;
        font-weight: 700;
    }

    .building-page {
        background: linear-gradient(180deg, #f4f7fb 0%, #eef3f9 100%);
        min-height: 100vh;
        padding-bottom: 30px;
    }

    .building-page .main-card {
        border: 0;
        border-radius: 28px;
        overflow: hidden;
        background: #ffffff;
        box-shadow: 0 20px 60px rgba(15, 23, 42, 0.10);
    }

    .building-page .top-banner {
        position: relative;
        overflow: hidden;
        background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 45%, #4f46e5 100%);
        color: #fff;
        padding: 30px 32px;
    }

    .building-page .top-banner::before {
        content: '';
        position: absolute;
        right: -40px;
        top: -40px;
        width: 180px;
        height: 180px;
        background: rgba(255,255,255,.10);
        border-radius: 50%;
    }

    .building-page .top-banner::after {
        content: '';
        position: absolute;
        right: 80px;
        bottom: -50px;
        width: 140px;
        height: 140px;
        background: rgba(255,255,255,.08);
        border-radius: 50%;
    }

    .building-page .top-banner h4 {
        margin-bottom: 6px;
        font-weight: 800;
        font-size: 26px;
        position: relative;
        z-index: 2;
    }

    .building-page .top-banner .small {
        font-size: 14px;
        opacity: .92;
        position: relative;
        z-index: 2;
    }

    .building-page .back-btn {
        position: relative;
        z-index: 2;
        border-radius: 14px;
        padding: 10px 16px;
        font-weight: 600;
        border: none;
        box-shadow: 0 8px 20px rgba(0,0,0,.12);
    }

    .building-page .wizard-sidebar {
        background: linear-gradient(180deg, #f9fbff 0%, #f3f7fd 100%);
        min-height: 100%;
        padding: 28px 18px;
        border-right: 1px solid #e8eef7;
    }

    .building-page .wizard-step {
        position: relative;
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 15px 16px;
        border-radius: 18px;
        background: #fff;
        border: 1px solid #e7edf6;
        color: #64748b;
        font-weight: 700;
        margin-bottom: 16px;
        transition: all .25s ease;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
    }

    .building-page .wizard-step:hover {
        transform: translateY(-1px);
    }

    .building-page .wizard-step.active {
        background: linear-gradient(135deg, #2563eb, #4f46e5);
        color: #fff;
        border-color: transparent;
        box-shadow: 0 14px 34px rgba(79, 70, 229, 0.28);
    }

    .building-page .wizard-step-number {
        width: 38px;
        height: 38px;
        min-width: 38px;
        border-radius: 50%;
        background: #eef4ff;
        color: #1d4ed8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 800;
    }

    .building-page .wizard-step.active .wizard-step-number {
        background: rgba(255,255,255,.18);
        color: #fff;
    }

    .building-page .wizard-step small {
        display: block;
        font-size: 12px;
        font-weight: 500;
        opacity: .8;
        margin-top: 2px;
    }

    .building-page .form-area {
        padding: 34px;
        background: #fff;
    }

    .building-page .step-pane {
        display: none;
        animation: fadeIn .28s ease-in-out;
    }

    .building-page .step-pane.active {
        display: block;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .building-page .section-header {
        margin-bottom: 22px;
    }

    .building-page .section-title {
        font-size: 26px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 6px;
        letter-spacing: -.2px;
    }

    .building-page .section-subtitle {
        color: #64748b;
        font-size: 14px;
        margin-bottom: 0;
    }

    .building-page .content-block {
        background: #ffffff;
        border: 1px solid #edf2f8;
        border-radius: 22px;
        padding: 24px;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04);
    }

    .building-page .form-label {
        font-weight: 700;
        color: #334155;
        margin-bottom: 8px;
        font-size: 14px;
    }

    .building-page .form-control,
    .building-page .form-select {
        min-height: 50px;
        border-radius: 14px;
        border: 1px solid #d7e0ec;
        background: #fbfdff;
        box-shadow: none;
        padding: 12px 14px;
        transition: all .2s ease;
    }

    .building-page textarea.form-control {
        min-height: 120px;
        resize: vertical;
    }

    .building-page .form-control:focus,
    .building-page .form-select:focus {
        border-color: #4f46e5;
        background: #fff;
        box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.10);
    }

    .building-page .error-text {
        font-size: 13px;
        color: #dc2626;
        margin-top: 6px;
        font-weight: 500;
    }

    .building-page .doc-card {
        background: linear-gradient(180deg, #fbfdff 0%, #f6f9fe 100%);
        border: 1px solid #e5edf8;
        border-radius: 20px;
        padding: 20px;
        margin-bottom: 18px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.05);
    }

    .building-page .doc-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }

    .building-page .doc-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #eaf2ff;
        color: #1d4ed8;
        border-radius: 999px;
        padding: 8px 14px;
        font-size: 13px;
        font-weight: 700;
    }

    .building-page .review-box {
        background: linear-gradient(180deg, #fbfdff 0%, #f6f9fe 100%);
        border: 1px solid #e5edf7;
        border-radius: 22px;
        padding: 24px;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.5);
    }

    .building-page .review-item {
        background: #fff;
        border: 1px solid #ebf0f7;
        border-radius: 16px;
        padding: 16px;
        height: 100%;
    }

    .building-page .review-item strong {
        display: block;
        color: #475569;
        font-size: 13px;
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: .4px;
    }

    .building-page .review-item div {
        color: #0f172a;
        font-weight: 600;
        word-break: break-word;
    }

    .building-page .action-btn {
        min-width: 140px;
        border-radius: 14px;
        padding: 11px 20px;
        font-weight: 700;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
    }

    .building-page .btn-primary {
        background: linear-gradient(135deg, #2563eb, #4f46e5);
        border: none;
    }

    .building-page .btn-primary:hover {
        background: linear-gradient(135deg, #1d4ed8, #4338ca);
    }

    .building-page .btn-success {
        background: linear-gradient(135deg, #059669, #16a34a);
        border: none;
    }

    .building-page .btn-secondary {
        border: none;
        background: #e2e8f0;
        color: #1e293b;
    }

    .building-page .btn-outline-primary,
    .building-page .btn-outline-danger {
        border-radius: 12px;
        font-weight: 600;
    }

    .building-page .switch-wrap {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px 16px;
        background: #f8fbff;
        border: 1px solid #e5edf7;
        border-radius: 16px;
        min-height: 52px;
    }

    .building-page .form-check-input {
        width: 52px;
        height: 26px;
        cursor: pointer;
        box-shadow: none;
    }

    .building-page .status-pill {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 999px;
        background: #dcfce7;
        color: #15803d;
        font-weight: 700;
        font-size: 13px;
    }

    .building-page .alert {
        border: 0;
        border-radius: 16px;
        padding: 14px 18px;
        font-weight: 600;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.05);
    }

    .building-page .alert-success {
        background: #ecfdf3;
        color: #166534;
    }

    .building-page .alert-danger {
        background: #fef2f2;
        color: #991b1b;
    }

    .building-page .alert-warning {
        background: #fff7ed;
        color: #9a3412;
    }

    .building-page .mini-note {
        font-size: 13px;
        color: #64748b;
        margin-top: 4px;
    }

    @media (max-width: 991px) {
        .building-page .wizard-sidebar {
            border-right: 0;
            border-bottom: 1px solid #e8eef7;
        }

        .building-page .wizard-step {
            margin-bottom: 12px;
        }
    }

    @media (max-width: 767px) {
        .building-page .form-area {
            padding: 22px;
        }

        .building-page .top-banner {
            padding: 24px 20px;
        }

        .building-page .section-title {
            font-size: 22px;
        }

        .building-page .content-block {
            padding: 18px;
        }

        .building-page .action-btn {
            min-width: auto;
            width: 100%;
        }
    }
</style>

<div class="main-panel mz-panel building-page">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit tenant</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('tenant.index')])</div></div>
      <div class="mz-card main-card">
        <div class="skin-body">
                    @if(session('success'))
                        <div class="alert alert-success mx-3 mt-3 mb-0">
                            <i class="mdi mdi-check-circle-outline me-1"></i> {{ session('success') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger mx-3 mt-3 mb-0">
                            <i class="mdi mdi-alert-circle-outline me-1"></i> {{ session('error') }}
                        </div>
                    @endif

                    @if(session('warning'))
                        <div class="alert alert-warning mx-3 mt-3 mb-0">
                            <i class="mdi mdi-alert-outline me-1"></i> {{ session('warning') }}
                        </div>
                    @endif

               <form action="{{ route('tenant.update', $tenant->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
                   <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">


                        <div class="row g-0">
                            <div class="col-lg-3 wizard-sidebar">
                                <div class="wizard-step active" id="nav-step-1">
                                    <div class="wizard-step-number">1</div>
                                    <div>
                                  Tenant Details

                                        <small>Choose the building where this tenant belongs</small>
                                    </div>
                                </div>
              <div class="wizard-step" id="nav-step-2">
                                    <div class="wizard-step-number">2</div>
                                    <div>
                                        Information
                                        <small>Upload legal or related documents for this tenant</small>
                                    </div>
                                </div>

                                <div class="wizard-step" id="nav-step-3">
                                    <div class="wizard-step-number">3</div>
                                    <div>
                                        Documents
                                        <small>Upload legal or related documents for this tenant</small>
                                    </div>
                                </div>

                                <div class="wizard-step" id="nav-step-4">
                                    <div class="wizard-step-number">4</div>
                                    <div>
                                       Confirm Tenant Details
                                        <small>Review information before saving</small>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-9 form-area">

                                <!-- Step 1 -->
                                <div class="step-pane active" id="step-1">
                                    <div class="section-header">
                                        <div class="section-title">Basic Information</div>
                                        <p class="section-subtitle">Select the main tenant details in a clean and structured way.</p>
                                    </div>

                                    <div class="content-block">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label required">Name *</label>
                                               <input type="text" id="name" class="form-control" value="{{$tenant->name}}">
                                                @error('name')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Description</label>
                                                <input type="text" id="description" class="form-control" value="{{$tenant->description}}">
                                                @error('description')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label required">Nationality</label>
                                              
                                                 <select name="nationality" class="form-control">
    <option value="">Select</option>
    @foreach($nationlity as $nationl)
        <option value="{{ $nationl->id }}"
            {{ old('nationality', $tenant->nationlity) == $nationl->id ? 'selected' : '' }}>
            {{ $nationl->name }}
        </option>
    @endforeach
</select>
                                                @error('nationlity')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Mobile Number</label>
                                                <input type="text" name="mobile_number" id="mobile_number" class="form-control"  value="{{$tenant->mobile_number}}">
                                                @error('mobile_number')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-12 mb-0">
                                                <label class="form-label required">Alternative Mobile Number
</label>
                                                <input type="text" name="alternative_mobile_number" id="alternative_mobile_number" class="form-control"   value="{{$tenant->altranative_number}}">
                                                @error('alternative_mobile_number')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end mt-4">
                                        <button type="button" class="btn btn-primary action-btn" onclick="changeStep(2)">
                                            Next <i class="mdi mdi-arrow-right"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Step 2 -->
                                <div class="step-pane" id="step-2">
                                    <div class="section-header">
                                        <div class="section-title">Information Details</div>
                                        <p class="section-subtitle">Add description, notes, map coordinates, and status information.</p>
                                    </div>

                                    <div class="content-block">
                                        <div class="row">
                                            <div class="col-md-12 mb-3">
                                                <label class="form-label required">Email</label>
                                             <input type="text" name="email" class="form-control"  placeholder="Enter Email" value="{{$tenant->email}}"></input>
                                                @error('email')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Address *</label>
                                                <input type="text" name="address" class="form-control"  placeholder="Enter Address" value="{{$tenant->address}}">
                                                @error('address')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Tenant Type*</label>
<select name="tenant_type" class="form-control">
    <option value="">Select</option>
    @foreach($tenantTypes as $idType)
        <option value="{{ $idType->id }}"
            {{ old('tenant_type', $tenant->tenant_type) == $idType->id ? 'selected' : '' }}>
            {{ $idType->name }}
        </option>
    @endforeach
</select>
                                                @error('tenant_type')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Trade License Number*</label>
                                                <input type="text" name="trade_license_number" class="form-control"  placeholder="Enter Trade License Number" value="{{$tenant->trade_license_number}}">
                                                @error('trade_license_number')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">ID Type*</label>
                                                <select name="id_type" class="form-control">
    <option value="">Select</option>
    @foreach($idTypes as $idType)
        <option value="{{ $idType->id }}"
            {{ old('id_type', $tenant->id_type) == $idType->id ? 'selected' : '' }}>
            {{ $idType->name }}
        </option>
    @endforeach
</select>
                                                @error('id_type')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">ID Number*</label>
                                                <input type="text" name="id_number" class="form-control"  placeholder="Enter ID Number"  value="{{$tenant->id_number}}">
                                                @error('id_number')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>
                                               <div class="col-md-6 mb-3">
                                                <label class="form-label">ID Validity *</label>
                                            <input type="date" name="id_validity" class="form-control"  value="{{$tenant->id_validity}}">
                                            </div>
                                            <div class="col-md-6 mb-0">
                                                <label class="form-label d-block">Sponsor Name*</label>
                                                 <input type="text" name="sponsar_name" class="form-control" placeholder="Enter Sponsor Name"  value="{{$tenant->sponsar_name}}">
                                                @error('sponsar_name')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>

                                                <div class="col-md-6 mb-3">
                                                <label class="form-label">Sponsor ID Type*</label>
                                                <select name="sponsar_id_type" class="form-control">
<option value="">Select</option>
@foreach($sponsarIdTypes as $idType)
<option value="{{ $idType->id }}"
            {{ old('sponsar_id_type', $tenant->sponsar_id_type) == $idType->id ? 'selected' : '' }}>
            {{ $idType->name }}
        </option>
@endforeach

</select>
                                                @error('sponsar_id_type')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Sponsor ID Number*</label>
                                                <input type="text" name="sponsar_id_number" class="form-control" value="{{$tenant->sponsar_id_number}}" placeholder="Enter Sponsor ID Number">
                                                @error('sponsar_id_number')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>

                                                         <div class="col-md-6 mb-3">
                                                <label class="form-label">Sponsor  ID Validity *</label>
                                            <input type="date" name="sponsar_id_validity" class="form-control" value="{{$tenant->sponsar_id_validity}}">
                                            </div>

                                             <div class="col-md-6 mb-3">
                                                <label class="form-label">Status*</label>
                                                <select name="status" class="form-control">
    <option value="Active" 
        @selected(old('status', $tenant->status) == 'Active')>
        Active
    </option>

    <option value="Blacklisted" 
        @selected(old('status', $tenant->status) == 'Blacklisted')>
        Blacklisted
    </option>
</select>
                                                @error('status')
                                                    <div class="error-text">{{ $message }}</div>
                                                @enderror
                                            </div>
                                                                  <div class="col-md-6 mb-3">
                                                <label class="form-label">Remarks *</label>
                                           <input type="text" name="remarks" class="form-control" value="{{$tenant->remarks}}">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mt-4">
                                        <button type="button" class="btn btn-secondary action-btn" onclick="changeStep(1)">
                                            <i class="mdi mdi-arrow-left"></i> Back
                                        </button>
                                        <button type="button" class="btn btn-primary action-btn" onclick="changeStep(3)">
                                            Next <i class="mdi mdi-arrow-right"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Step 3 -->
                                <div class="step-pane" id="step-3">
                                    <div class="section-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div>
                                            <div class="section-title">Upload Documents</div>
                                            <p class="section-subtitle">Add one or more documents with details and file attachments.</p>
                                        </div>
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addDocumentRow()">
                                            <i class="mdi mdi-plus"></i> Add Document
                                        </button>
                                    </div>

                        <div id="document-wrapper">

    {{-- EXISTING DOCUMENTS --}}
    @foreach($tenant->documents ?? [] as $doc)
    <div class="doc-card document-row">

        <input type="hidden" name="doc_ids[]" value="{{ $doc->id }}">

        <div class="doc-card-head">
            <span class="doc-badge">
                <i class="mdi mdi-file-document-outline"></i> Existing Document
            </span>

            <button type="button" class="btn btn-sm btn-outline-danger"
                onclick="removeDocumentRow(this)">
                <i class="mdi mdi-delete"></i> Remove
            </button>
        </div>

        <div class="row">
            <div class="col-md-3 mb-3">
                <select name="doc_type[]" class="form-select">
                    <option value="">Select Doc Type</option>
                    @foreach($docTypes as $docType)
                        <option value="{{ $docType->id }}"
                            {{ $doc->doc_type == $docType->id ? 'selected' : '' }}>
                            {{ $docType->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3 mb-3">
                <input type="text" name="doc_number[]" class="form-control"
                       value="{{ $doc->doc_number }}">
            </div>

            <div class="col-md-2 mb-3">
                <input type="date" name="doc_issue_date[]" class="form-control"
                       value="{{ $doc->doc_issue_date }}">
            </div>

            <div class="col-md-2 mb-3">
                <input type="date" name="doc_expiry_date[]" class="form-control"
                       value="{{ $doc->doc_expiry_date }}">
            </div>

            <div class="col-md-2 mb-3">
                <input type="file" name="document[]" class="form-control">

                @if($doc->document)
                    <a href="{{ asset('uploads/tenant/'.$doc->document) }}" target="_blank">View</a>
                @endif
            </div>
        </div>
    </div>
    @endforeach

</div>

{{-- TEMPLATE (OUTSIDE WRAPPER) --}}
<div id="document-template" style="display:none;">
    <div class="doc-card document-row">
        <div class="doc-card-head">
            <span class="doc-badge">
                <i class="mdi mdi-file-document-outline"></i> New Document
            </span>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeDocumentRow(this)">
                <i class="mdi mdi-delete"></i> Remove
            </button>
        </div>

        <div class="row">
            <div class="col-md-3 mb-3">
                <select name="doc_type[]" class="form-select">
                    <option value="">Select Doc Type</option>
                    @foreach($docTypes as $docType)
                        <option value="{{ $docType->id }}">{{ $docType->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3 mb-3">
                <input type="text" name="doc_number[]" class="form-control" placeholder="Document number">
            </div>

            <div class="col-md-2 mb-3">
                <input type="date" name="doc_issue_date[]" class="form-control">
            </div>

            <div class="col-md-2 mb-3">
                <input type="date" name="doc_expiry_date[]" class="form-control">
            </div>

            <div class="col-md-2 mb-3">
                <input type="file" name="document[]" class="form-control">
            </div>
        </div>
    </div>
</div>

                                    @error('doc_type.*')
                                        <div class="error-text">{{ $message }}</div>
                                    @enderror
                                    @error('document.*')
                                        <div class="error-text">{{ $message }}</div>
                                    @enderror

                                    <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mt-4">
                                        <button type="button" class="btn btn-secondary action-btn" onclick="changeStep(2)">
                                            <i class="mdi mdi-arrow-left"></i> Back
                                        </button>
                                        <button type="button" class="btn btn-primary action-btn" onclick="fillReview(); changeStep(4)">
                                            Next <i class="mdi mdi-arrow-right"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Step 4 -->
                      <!-- Step 4 -->
<div class="step-pane" id="step-4">
    <div class="section-header">
        <div class="section-title">Review & Submit</div>
        <p class="section-subtitle">Check the entered values carefully before saving the tenant record.</p>
    </div>

    <div class="review-box">
        <div class="row g-3">

            <!-- BASIC INFO -->
            <div class="col-md-6">
                <div class="review-item">
                    <strong>Name</strong>
                    <div id="review_name">-</div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="review-item">
                    <strong>Mobile</strong>
                    <div id="review_mobile">-</div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="review-item">
                    <strong>Alternative Mobile</strong>
                    <div id="review_alt_mobile">-</div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="review-item">
                    <strong>Email</strong>
                    <div id="review_email">-</div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="review-item">
                    <strong>Address</strong>
                    <div id="review_address">-</div>
                </div>
            </div>

            <!-- EXTRA INFO -->
            <div class="col-md-6">
                <div class="review-item">
                    <strong>Tenant Type</strong>
                    <div id="review_tenant_type">-</div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="review-item">
                    <strong>Status</strong>
                    <div id="review_status">-</div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="review-item">
                    <strong>ID Number</strong>
                    <div id="review_id_number">-</div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="review-item">
                    <strong>ID Validity</strong>
                    <div id="review_id_validity">-</div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="review-item">
                    <strong>Sponsor Name</strong>
                    <div id="review_sponsor_name">-</div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="review-item">
                    <strong>Sponsor ID</strong>
                    <div id="review_sponsor_id">-</div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="review-item">
                    <strong>Remarks</strong>
                    <div id="review_remarks">-</div>
                </div>
            </div>

        </div>
    </div>

    <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mt-4">
        <button type="button" class="btn btn-secondary action-btn" onclick="changeStep(3)">
            <i class="mdi mdi-arrow-left"></i> Back
        </button>
        <button type="submit" class="btn btn-success action-btn">
            <i class="mdi mdi-content-save"></i> Save Tenant
        </button>
    </div>
</div>

                            </div>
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
    function changeStep(step) {
        document.querySelectorAll('.step-pane').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.wizard-step').forEach(el => el.classList.remove('active'));

        document.getElementById('step-' + step).classList.add('active');
        document.getElementById('nav-step-' + step).classList.add('active');
    }

function addDocumentRow() {
    let wrapper = document.getElementById('document-wrapper');
    let template = document.getElementById('document-template').innerHTML;

    wrapper.insertAdjacentHTML('beforeend', template);
}

function removeDocumentRow(button) {
    let row = button.closest('.document-row');

    let docIdInput = row.querySelector('input[name="doc_ids[]"]');

    if (docIdInput) {
        // existing → mark delete
        let input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'delete_doc_ids[]';
        input.value = docIdInput.value;

        document.querySelector('form').appendChild(input);

        row.style.display = 'none';
    } else {
        // new → remove
        row.remove();
    }
}

    const statusInput = document.getElementById('statusInput');
    const statusLabel = document.getElementById('statusLabel');



function fillReview(){

document.getElementById('review_name').innerText =
document.getElementById('name').value || '-';

document.getElementById('review_mobile').innerText =
document.getElementById('mobile_number').value || '-';

document.getElementById('review_alt_mobile').innerText =
document.getElementById('alternative_mobile_number').value || '-';

document.getElementById('review_email').innerText =
document.querySelector('[name="email"]').value || '-';

document.getElementById('review_address').innerText =
document.querySelector('[name="address"]').value || '-';

document.getElementById('review_tenant_type').innerText =
document.querySelector('[name="tenant_type"] option:checked')?.text || '-';

document.getElementById('review_status').innerText =
document.querySelector('[name="status"]').value || '-';

document.getElementById('review_id_number').innerText =
document.querySelector('[name="id_number"]').value || '-';

document.getElementById('review_id_validity').innerText =
document.querySelector('[name="id_validity"]').value || '-';

document.getElementById('review_sponsor_name').innerText =
document.querySelector('[name="sponsar_name"]').value || '-';

document.getElementById('review_sponsor_id').innerText =
document.querySelector('[name="sponsar_id_number"]').value || '-';

document.getElementById('review_remarks').innerText =
document.querySelector('[name="remarks"]').value || '-';

}
</script>
@endsection