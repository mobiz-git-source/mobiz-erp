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
      <div class="mz-hero"><div><h1>Edit property unit</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('units.index')])</div></div>
      <div class="mz-card main-card">
        <div class="skin-body">

                    <!-- ALERTS -->
                    @if(session('success'))
                        <div class="alert alert-success mx-3 mt-3">{{ session('success') }}</div>
                    @endif

                    <!-- FORM -->
                    <form action="{{ route('units.update', $unit->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                   <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                        <div class="row g-0">

                            <!-- SIDEBAR -->
                            <div class="col-lg-3 wizard-sidebar">
                                <div class="wizard-step active" id="nav-step-1">1. Building</div>
                                <div class="wizard-step" id="nav-step-2">2. Unit</div>
                                <div class="wizard-step" id="nav-step-3">3. Documents</div>
                                <div class="wizard-step" id="nav-step-4">4. Review</div>
                            </div>

                            <!-- CONTENT -->
                            <div class="col-lg-9 form-area">

                                <!-- STEP 1 -->
                                <div class="step-pane active" id="step-1">

                                    <div class="content-block">
                                        <div class="row">

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label required">Building</label>
                                                <select name="building_id" id="buildingSelect" class="form-control">
                                                    <option value="">Select</option>
                                                    @foreach($buildings as $building)
                                                        <option value="{{ $building->id }}"
                                                            data-no="{{ $building->bulding_no }}"
                                                            data-plot="{{ $building->ploat_no }}"
                                                            data-desc="{{ $building->description }}"
                                                            data-address="{{ $building->address }}"
                                                            {{ $unit->bulding_id == $building->id ? 'selected' : '' }}>
                                                            {{ $building->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label>Building No</label>
                                                <input type="text" id="b_no" class="form-control">
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label>Plot No</label>
                                                <input type="text" id="b_plot" class="form-control">
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label>Description</label>
                                                <input type="text" id="b_desc" class="form-control">
                                            </div>

                                            <div class="col-md-12">
                                                <label>Address</label>
                                                <textarea id="b_address" class="form-control"></textarea>
                                            </div>

                                        </div>
                                    </div>

                                    <button type="button" onclick="changeStep(2)" class="btn btn-primary mt-3">Next</button>
                                </div>

                                <!-- STEP 2 -->
                                <div class="step-pane" id="step-2">

                                    <div class="content-block">
                                        <div class="row">

                                            <div class="col-md-6 mb-3">
                                                <label>Unit Name</label>
                                                <input type="text" name="name" class="form-control"
                                                       value="{{ old('name', $unit->name) }}">
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label>Unit Type</label>
                                                <select name="unit_type_id" class="form-control">
                                                    @foreach($unitTypes as $type)
                                                        <option value="{{ $type->id }}"
                                                            {{ $unit->unit_type_id == $type->id ? 'selected' : '' }}>
                                                            {{ $type->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label>Bedrooms</label>
                                                <input type="text" name="bedrooms" class="form-control"
                                                       value="{{ old('bedrooms', $unit->bedrooms) }}">
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label>Bathrooms</label>
                                                <input type="text" name="bathrooms" class="form-control"
                                                       value="{{ old('bathrooms', $unit->bathroom) }}">
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label>Premise</label>
                                                <input type="text" name="premise_number" class="form-control"
                                                       value="{{ old('premise_number', $unit->premise_no) }}">
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label>Status</label>
                                                <select name="unit_status" class="form-control">
                                                    <option {{ $unit->unit_status=='Occupied'?'selected':'' }}>Occupied</option>
                                                    <option {{ $unit->unit_status=='Vacant'?'selected':'' }}>Vacant</option>
                                                    <option {{ $unit->unit_status=='Renovation'?'selected':'' }}>Renovation</option>
                                                    <option {{ $unit->unit_status=='Disputed'?'selected':'' }}>Disputed</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label>Remarks 1</label>
                                                <input type="text" name="remarks_1" class="form-control"
                                                       value="{{ old('remarks_1', $unit->remarks_1) }}">
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label>Remarks 2</label>
                                                <input type="text" name="remarks_2" class="form-control"
                                                       value="{{ old('remarks_2', $unit->remarks_2) }}">
                                            </div>

                                            <div class="col-md-12">
                                                <label>Address</label>
                                                <textarea name="address" class="form-control">{{ old('address', $unit->address) }}</textarea>
                                            </div>

                                        </div>
                                    </div>

                                    <button onclick="changeStep(1)" type="button" class="btn btn-secondary mt-3">Back</button>
                                    <button onclick="changeStep(3)" type="button" class="btn btn-primary mt-3">Next</button>
                                </div>

                                <!-- STEP 3 DOCUMENT -->
                                <div class="step-pane" id="step-3">
     <span class="doc-badge">Existing Document</span>
                                    @foreach($unit->detail ?? [] as $doc)
                                    <div class="doc-card">
                                        <input type="hidden" name="doc_ids[]" value="{{ $doc->id }}">
   <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeDocumentRow(this)">
            <i class="mdi mdi-delete"></i> Remove
        </button>
                                        <div class="row">
                                            <div class="col-md-3">
                                                <select name="doc_type[]" class="form-control">
                                                    @foreach($docTypes as $type)
                                                        <option value="{{ $type->id }}"
                                                            {{ $doc->doc_type == $type->id ? 'selected':'' }}>
                                                            {{ $type->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-3">
                                                <input type="text" name="doc_number[]" class="form-control"
                                                       value="{{ $doc->doc_number }}">
                                            </div>

                                            <div class="col-md-2">
                                                <input type="date" name="doc_issue_date[]" class="form-control"
                                                       value="{{ $doc->doc_issue_date }}">
                                            </div>

                                            <div class="col-md-2">
                                                <input type="date" name="doc_expiry_date[]" class="form-control"
                                                       value="{{ $doc->doc_expiry_date }}">
                                            </div>

                                            <div class="col-md-2">
                                                <input type="file" name="document[]" class="form-control">
                                                <a href="{{ asset('uploads/units/'.$doc->document) }}" target="_blank">View</a>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                              <div id="document-wrapper">
                                        <div class="doc-card document-row">
                                            <div class="doc-card-head">
                                                <span class="doc-badge">
                                                    <i class="mdi mdi-file-document-outline"></i> Document Entry
                                                </span>
                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeDocumentRow(this)">
                                                    <i class="mdi mdi-delete"></i> Remove
                                                </button>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-3 mb-3">
                                                    <label class="form-label">Doc. Type</label>
                                                    <select name="doc_type[]" class="form-select">
                                                        <option value="">Select Doc Type</option>
                                                        @foreach($docTypes as $docType)
                                                            <option value="{{ $docType->id }}">{{ $docType->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="col-md-3 mb-3">
                                                    <label class="form-label">Number</label>
                                                    <input type="text" name="doc_number[]" class="form-control" placeholder="Document number">
                                                </div>

                                                <div class="col-md-2 mb-3">
                                                    <label class="form-label">Issue Date</label>
                                                    <input type="date" name="doc_issue_date[]" class="form-control">
                                                </div>

                                                <div class="col-md-2 mb-3">
                                                    <label class="form-label">Expiry Date</label>
                                                    <input type="date" name="doc_expiry_date[]" class="form-control">
                                                </div>

                                                <div class="col-md-2 mb-3">
                                                    <label class="form-label">File</label>
                                                    <input type="file" name="document[]" class="form-control">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <button onclick="changeStep(2)" type="button" class="btn btn-secondary mt-3">Back</button>
                                    <button onclick="changeStep(4)" type="button" class="btn btn-primary mt-3">Next</button>
                                </div>

                                <!-- STEP 4 -->
                                <div class="step-pane" id="step-4">
                                    <h5>Review & Submit</h5>

                                    <button onclick="changeStep(3)" type="button" class="btn btn-secondary mt-3">Back</button>
                                    <button type="submit" class="btn btn-success mt-3">Update Unit</button>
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
function changeStep(step){
    document.querySelectorAll('.step-pane').forEach(e=>e.classList.remove('active'));
    document.querySelectorAll('.wizard-step').forEach(e=>e.classList.remove('active'));

    document.getElementById('step-'+step).classList.add('active');
    document.getElementById('nav-step-'+step).classList.add('active');
}

/* AUTO FILL BUILDING */
window.onload = function(){
    let select = document.getElementById('buildingSelect');
    let opt = select.options[select.selectedIndex];

    if(opt){
        document.getElementById('b_desc').value = opt.dataset.desc ?? '';
        document.getElementById('b_no').value = opt.dataset.no ?? '';
        document.getElementById('b_plot').value = opt.dataset.plot ?? '';
        document.getElementById('b_address').value = opt.dataset.address ?? '';
    }
};

document.getElementById('buildingSelect').addEventListener('change', function(){
    let opt = this.options[this.selectedIndex];

    document.getElementById('b_desc').value = opt.dataset.desc ?? '';
    document.getElementById('b_no').value = opt.dataset.no ?? '';
    document.getElementById('b_plot').value = opt.dataset.plot ?? '';
    document.getElementById('b_address').value = opt.dataset.address ?? '';
});

function removeDocumentRow(button) {
    let row = button.closest('.doc-card');

    // check if existing record (has hidden doc_id)
    let docIdInput = row.querySelector('input[name="doc_ids[]"]');

    if (docIdInput) {
        // mark for deletion instead of removing
        let deleteInput = document.createElement('input');
        deleteInput.type = 'hidden';
        deleteInput.name = 'delete_doc_ids[]';
        deleteInput.value = docIdInput.value;

        document.querySelector('form').appendChild(deleteInput);

        row.style.display = 'none'; // hide visually
    } else {
        // new row → just remove
        row.remove();
    }
}
</script>
@endsection