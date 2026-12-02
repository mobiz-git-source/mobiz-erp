@php
    $isEdit = isset($units);
    $buildingDetails = old('doc_type') ? old('doc_type') : ($isEdit && $units->detail ? $units->detail->toArray() : []);
@endphp

<style>
    .building-form-wrapper{
        background: linear-gradient(135deg, #f8fbff 0%, #eef4ff 100%);
        border-radius: 24px;
        padding: 24px;
    }

    .step-tabs{
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 24px;
    }

    .step-tab{
        flex: 1;
        min-width: 180px;
        border: none;
        border-radius: 16px;
        padding: 14px 18px;
        background: #ffffff;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        display: flex;
        align-items: center;
        gap: 12px;
        transition: all .25s ease;
        cursor: pointer;
        color: #334155;
        font-weight: 600;
    }

    .step-tab.active{
        background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 14px 30px rgba(37, 99, 235, 0.25);
    }

    .step-number{
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        background: rgba(255,255,255,0.18);
        border: 1px solid rgba(255,255,255,0.25);
    }

    .step-tab:not(.active) .step-number{
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #dbeafe;
    }

    .form-step-card{
        background: #fff;
        border: 0;
        border-radius: 22px;
        box-shadow: 0 10px 35px rgba(15, 23, 42, 0.08);
        overflow: hidden;
    }

    .form-step-header{
        padding: 20px 24px;
        border-bottom: 1px solid #eef2f7;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    }

    .form-step-header h5{
        margin: 0;
        font-weight: 700;
        color: #0f172a;
    }

    .form-step-header p{
        margin: 6px 0 0;
        color: #64748b;
        font-size: 14px;
    }

    .form-step-body{
        padding: 24px;
    }

    .input-label{
        font-size: 13px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 8px;
    }

    .form-control,
    .form-select{
        border-radius: 14px;
        min-height: 48px;
        border: 1px solid #dbe2ea;
        box-shadow: none;
        padding-left: 14px;
    }

    textarea.form-control{
        min-height: 110px;
    }

    .form-control:focus,
    .form-select:focus{
        border-color: #2563eb;
        box-shadow: 0 0 0 0.18rem rgba(37,99,235,.12);
    }

    .nice-switch{
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 18px;
        border: 1px solid #dbe2ea;
        border-radius: 16px;
        background: #f8fafc;
        min-height: 56px;
    }

    .doc-card{
        border: 1px solid #e5e7eb;
        border-radius: 20px;
        padding: 18px;
        background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%);
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.05);
        position: relative;
    }

    .doc-badge{
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #eef2ff;
        color: #4338ca;
        font-size: 12px;
        font-weight: 700;
        padding: 8px 12px;
        border-radius: 999px;
        margin-bottom: 14px;
    }

    .remove-doc{
        position: absolute;
        top: 14px;
        right: 14px;
        border: none;
        background: #fee2e2;
        color: #dc2626;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        font-size: 14px;
        transition: .2s;
    }

    .remove-doc:hover{
        background: #fecaca;
    }

    .action-bar{
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-top: 24px;
        flex-wrap: wrap;
    }

    .btn-modern{
        border-radius: 14px;
        padding: 12px 22px;
        font-weight: 600;
        min-width: 130px;
    }

    .btn-gradient{
        background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
        color: #fff;
        border: none;
        box-shadow: 0 12px 24px rgba(79,70,229,.22);
    }

    .btn-gradient:hover{
        color: #fff;
        opacity: .96;
    }

    .btn-soft{
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #dbeafe;
    }

    .error-text{
        color: #dc2626;
        font-size: 13px;
        margin-top: 6px;
        font-weight: 500;
    }

    .section-divider{
        height: 1px;
        background: linear-gradient(90deg, transparent, #e2e8f0, transparent);
        margin: 8px 0 20px;
    }

    .upload-box{
        border: 1.5px dashed #cbd5e1;
        border-radius: 16px;
        padding: 14px;
        background: #f8fafc;
    }

    .step-pane{
        display: none;
    }

    .step-pane.active{
        display: block;
        animation: fadeIn .25s ease-in-out;
    }

    @keyframes fadeIn{
        from{opacity:0; transform: translateY(6px);}
        to{opacity:1; transform: translateY(0);}
    }

    @media (max-width: 768px){
        .building-form-wrapper{
            padding: 14px;
        }

        .form-step-body,
        .form-step-header{
            padding: 18px;
        }
    }
</style>

<div class="building-form-wrapper">

    <div class="step-tabs">
        <button type="button" class="step-tab active" data-step="1">
            <span class="step-number">1</span>
            <div>
                <div>Unit Info</div>
                <small class="d-block opacity-75">Basic details</small>
            </div>
        </button>
      <button type="button" class="step-tab" data-step="2">
            <span class="step-number">2</span>
            <div>
                <div>Unit Information</div>
                <small class="d-block opacity-75">Enter details about the unit</small>
            </div>
        </button>
        <button type="button" class="step-tab" data-step="3">
            <span class="step-number">3</span>
            <div>
                <div>Documents</div>
                <small class="d-block opacity-75">Upload records</small>
            </div>
        </button>
    </div>

    {{-- STEP 1 --}}
    <div class="step-pane active" id="step-1">
        <div class="form-step-card">
            <div class="form-step-header">
                <h5><i class="fa-solid fa-Unit me-2 text-primary"></i>Unit Information</h5>
                <p>Enter the basic Unit details in a clean and organized way.</p>
            </div>

            <div class="form-step-body">
                <div class="row g-4">

                    <div class="col-md-4">
                        <label class="input-label">Building No</label>
                        <input type="text" name="bulding_no" class="form-control" value="{{ old('bulding_no', $bulding->bulding_no ?? '') }}" placeholder="Enter building number">
                        @error('bulding_no') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="input-label">Plot No</label>
                        <input type="text" name="ploat_no" class="form-control" value="{{ old('ploat_no', $bulding->ploat_no ?? '') }}" placeholder="Enter plot number">
                        @error('ploat_no') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="input-label">Building Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $bulding->name ?? '') }}" placeholder="Enter building name">
                        @error('name') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="input-label">Address</label>
                        <textarea name="address" class="form-control" placeholder="Enter full address">{{ old('address', $bulding->address ?? '') }}</textarea>
                        @error('address') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="input-label">Description</label>
                        <textarea name="description" class="form-control" placeholder="Enter description">{{ old('description', $bulding->description ?? '') }}</textarea>
                        @error('description') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="input-label">Remarks 1</label>
                        <input type="text" name="remarks1" class="form-control" value="{{ old('remarks1', $bulding->remarks1 ?? '') }}" placeholder="Enter remarks 1">
                        @error('remarks1') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="input-label">Remarks 2</label>
                        <input type="text" name="remarks2" class="form-control" value="{{ old('remarks2', $bulding->remarks2 ?? '') }}" placeholder="Enter remarks 2">
                        @error('remarks2') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="input-label">Latitude</label>
                        <input type="text" name="latitude" class="form-control" value="{{ old('latitude', $bulding->latitude ?? '') }}" placeholder="Enter latitude">
                        @error('latitude') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="input-label">Longitude</label>
                        <input type="text" name="longitute" class="form-control" value="{{ old('longitute', $bulding->longitute ?? '') }}" placeholder="Enter longitude">
                        @error('longitute') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="input-label">Landmark</label>
                        <input type="text" name="landmark" class="form-control" value="{{ old('landmark', $bulding->landmark ?? '') }}" placeholder="Enter landmark">
                        @error('landmark') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="input-label">Building Status</label>
                        <div class="nice-switch">
                            <div>
                                <div class="fw-bold text-dark">Active Status</div>
                                <small class="text-muted">Enable or disable this building</small>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" name="status" value="1"
                                    {{ old('status', $bulding->status ?? 1) == 1 ? 'checked' : '' }}>
                            </div>
                        </div>
                        @error('status') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                </div>

                <div class="action-bar">
                    <div></div>
                    <button type="button" class="btn btn-gradient btn-modern next-step" data-next="2">
                        Next <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- STEP 2 --}}
    <div class="step-pane" id="step-2">
        <div class="form-step-card">
            <div class="form-step-header">
                <h5><i class="fa-solid fa-file-circle-plus me-2 text-primary"></i>Building Documents</h5>
                <p>Add document type, number, issue date, expiry date, and upload file.</p>
            </div>

            <div class="form-step-body">
                <div id="document-wrapper">
                    @if(old('doc_type'))
                        @foreach($unit->detail ?? [] as $doc)
                            <div class="doc-card mb-4 doc-item">
                                <button type="button" class="remove-doc"><i class="fa fa-times"></i></button>

                                <div class="doc-badge">
                                    <i class="fa-solid fa-file-lines"></i> Document {{ $loop->iteration }}
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="input-label">Doc Type</label>
                                        <select name="doc_type[]" class="form-select">
                                            <option value="">Select Doc Type</option>
                                            @foreach($docTypes as $doc)
                                                <option value="{{ $doc->id }}" {{ $docTypeOld == $doc->id ? 'selected' : '' }}>
                                                    {{ $doc->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error("doc_type.$key") <div class="error-text">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-3">
                                        <label class="input-label">Number</label>
                                        <input type="text" name="doc_number[]" class="form-control" value="{{ old('doc_number')[$key] ?? '' }}" placeholder="Document number">
                                        @error("doc_number.$key") <div class="error-text">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-2">
                                        <label class="input-label">Issue Date</label>
                                        <input type="date" name="doc_issue_date[]" class="form-control" value="{{ old('doc_issue_date')[$key] ?? '' }}">
                                        @error("doc_issue_date.$key") <div class="error-text">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-2">
                                        <label class="input-label">Expiry Date</label>
                                        <input type="date" name="doc_expiry_date[]" class="form-control" value="{{ old('doc_expiry_date')[$key] ?? '' }}">
                                        @error("doc_expiry_date.$key") <div class="error-text">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-2">
                                        <label class="input-label">Upload File</label>
                                        <div class="upload-box">
                                            <input type="file" name="document[]" class="form-control">
                                        </div>
                                        @error("document.$key") <div class="error-text">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @elseif($isEdit && isset($bulding) && $bulding->detail && $bulding->detail->count())
                        @foreach($bulding->detail as $key => $detail)
                            <div class="doc-card mb-4 doc-item">
                                <button type="button" class="remove-doc"><i class="fa fa-times"></i></button>

                                <div class="doc-badge">
                                    <i class="fa-solid fa-file-lines"></i> Document {{ $loop->iteration }}
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="input-label">Doc Type</label>
                                        <select name="doc_type[]" class="form-select">
                                            <option value="">Select Doc Type</option>
                                            @foreach($docTypes as $doc)
                                                <option value="{{ $doc->id }}" {{ $detail->doc_type == $doc->id ? 'selected' : '' }}>
                                                    {{ $doc->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="input-label">Number</label>
                                        <input type="text" name="doc_number[]" class="form-control" value="{{ $detail->doc_number }}" placeholder="Document number">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="input-label">Issue Date</label>
                                        <input type="date" name="doc_issue_date[]" class="form-control" value="{{ $detail->doc_issue_date }}">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="input-label">Expiry Date</label>
                                        <input type="date" name="doc_expiry_date[]" class="form-control" value="{{ $detail->doc_expiry_date }}">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="input-label">Upload File</label>
                                        <div class="upload-box">
                                            <input type="file" name="document[]" class="form-control">
                                        </div>

                                        @if($detail->document)
                                            <small class="text-muted d-block mt-2">
                                                Current: {{ $detail->document }}
                                            </small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="doc-card mb-4 doc-item">
                            <button type="button" class="remove-doc"><i class="fa fa-times"></i></button>

                            <div class="doc-badge">
                                <i class="fa-solid fa-file-lines"></i> Document 1
                            </div>

                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="input-label">Doc Type</label>
                                    <select name="doc_type[]" class="form-select">
                                        <option value="">Select Doc Type</option>
                                        @foreach($docTypes as $doc)
                                            <option value="{{ $doc->id }}">{{ $doc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="input-label">Number</label>
                                    <input type="text" name="doc_number[]" class="form-control" placeholder="Document number">
                                </div>

                                <div class="col-md-2">
                                    <label class="input-label">Issue Date</label>
                                    <input type="date" name="doc_issue_date[]" class="form-control">
                                </div>

                                <div class="col-md-2">
                                    <label class="input-label">Expiry Date</label>
                                    <input type="date" name="doc_expiry_date[]" class="form-control">
                                </div>

                                <div class="col-md-2">
                                    <label class="input-label">Upload File</label>
                                    <div class="upload-box">
                                        <input type="file" name="document[]" class="form-control">
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mb-3">
                    <button type="button" id="add-document" class="btn btn-soft btn-modern">
                        <i class="fa-solid fa-plus me-2"></i>Add More Document
                    </button>
                </div>

                <div class="action-bar">
                    <button type="button" class="btn btn-soft btn-modern prev-step" data-prev="1">
                        <i class="fa-solid fa-arrow-left me-2"></i>Previous
                    </button>

                    <button type="submit" class="btn btn-gradient btn-modern">
                        <i class="fa-solid fa-floppy-disk me-2"></i>{{ $isEdit ? 'Update Building' : 'Save Building' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<template id="document-template">
    <div class="doc-card mb-4 doc-item">
        <button type="button" class="remove-doc"><i class="fa fa-times"></i></button>

        <div class="doc-badge">
            <i class="fa-solid fa-file-lines"></i> <span class="doc-title">Document</span>
        </div>

        <div class="row g-3">
            <div class="col-md-3">
                <label class="input-label">Doc Type</label>
                <select name="doc_type[]" class="form-select">
                    <option value="">Select Doc Type</option>
                    @foreach($docTypes as $doc)
                        <option value="{{ $doc->id }}">{{ $doc->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="input-label">Number</label>
                <input type="text" name="doc_number[]" class="form-control" placeholder="Document number">
            </div>

            <div class="col-md-2">
                <label class="input-label">Issue Date</label>
                <input type="date" name="doc_issue_date[]" class="form-control">
            </div>

            <div class="col-md-2">
                <label class="input-label">Expiry Date</label>
                <input type="date" name="doc_expiry_date[]" class="form-control">
            </div>

            <div class="col-md-2">
                <label class="input-label">Upload File</label>
                <div class="upload-box">
                    <input type="file" name="document[]" class="form-control">
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabs = document.querySelectorAll('.step-tab');
        const panes = document.querySelectorAll('.step-pane');

        function showStep(step) {
            tabs.forEach(tab => {
                tab.classList.toggle('active', tab.dataset.step == step);
            });

            panes.forEach(pane => {
                pane.classList.toggle('active', pane.id === 'step-' + step);
            });
        }

        tabs.forEach(tab => {
            tab.addEventListener('click', function () {
                showStep(this.dataset.step);
            });
        });

        document.querySelectorAll('.next-step').forEach(btn => {
            btn.addEventListener('click', function () {
                showStep(this.dataset.next);
            });
        });

        document.querySelectorAll('.prev-step').forEach(btn => {
            btn.addEventListener('click', function () {
                showStep(this.dataset.prev);
            });
        });

        const wrapper = document.getElementById('document-wrapper');
        const template = document.getElementById('document-template');
        const addBtn = document.getElementById('add-document');

        function refreshDocumentTitles() {
            document.querySelectorAll('.doc-item').forEach((item, index) => {
                const title = item.querySelector('.doc-title');
                if (title) {
                    title.textContent = 'Document ' + (index + 1);
                } else {
                    const badge = item.querySelector('.doc-badge');
                    if (badge) {
                        badge.innerHTML = '<i class="fa-solid fa-file-lines"></i> Document ' + (index + 1);
                    }
                }
            });
        }

        addBtn.addEventListener('click', function () {
            const clone = template.content.cloneNode(true);
            wrapper.appendChild(clone);
            refreshDocumentTitles();
        });

        document.addEventListener('click', function (e) {
            if (e.target.closest('.remove-doc')) {
                const items = document.querySelectorAll('.doc-item');
                if (items.length > 1) {
                    e.target.closest('.doc-item').remove();
                    refreshDocumentTitles();
                }
            }
        });

        refreshDocumentTitles();
    });
</script>