@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<style>
    .select2-container { width: 100% !important; }
    .select2-container .select2-selection--single { height: 38px; line-height: 38px; }
    .btn-sm { padding: 3px 6px; font-size: 10px; }
</style>

<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav')
        <div class="col-12 grid-margin createtable">
            <div class="card">
                <div class="card-body">
                    <div class="wk-head"><h4 class="card-title">Add Palletization</h4><div class="wk-back">@include('partials.back-link', ['url' => route('palletizations.index')])</div></div>
 @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div><br />
                    @endif

                    <form id="palletForm" action="{{ route('palletizations.store') }}" method="POST">
                        @csrf
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <!-- Header Section -->
                        <div class="card p-3 mb-3">
                            <div class="row">
                                <div class="col-md-3">
                                    <label>Pallet No</label>
                                    <input type="text" name="pallet_no" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label>Length</label>
                                    <input type="number" name="length" value="0" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label>Width</label>
                                    <input type="number" name="width" value="0" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label>Height</label>
                                    <input type="number" name="height" value="0" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label>Weight</label>
                                    <input type="number" name="weight" value="0" class="form-control" required>
                                </div>
                               
                            </div>
                        </div>

                        <!-- Detail Section -->
                        <div class="card p-3">
                            <h5>Palletization Details</h5>
                            <table class="table table-bordered" id="detailsTable">
                                <thead>
                                    <tr>
                                        <th>OB Reference</th>
                                        <th>Type</th>
                                        <th>Product / Carton</th>
                                        <th>Qty</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="detailBody">
                                    <tr>
                                        <td>
                                            <select name="details[0][ob_reference_id]" class="form-control obReferenceSelect" required>
                                                <option value="">-- Select --</option>
                                                @foreach($outboundMasters as $ob)
                                                    <option value="{{ $ob->id }}" data-no="{{ $ob->doc_number }}">{{ $ob->doc_number }}</option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" name="details[0][ob_reference_no]" class="obReferenceNoInput">
                                        </td>
                                        <td>
                                            <select name="details[0][type]" class="form-control typeSelect" required>
                                                <option value="">-- Select --</option>
                                                <option value="Carton">Carton</option>
                                                <option value="Item">Item</option>
                                            </select>
                                        </td>
                                        <td class="dynamicSelectTd">
                                            <!-- will be filled by JS -->
                                        </td>
                                        <td>
                                            <input type="number" step="any" min="0" name="details[0][qty]" class="form-control qtyInput" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-danger btn-sm removeRow">x</button>
                                            <button type="button" class="btn btn-success btn-sm addRow">+</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <button type="submit" class="btn btn-primary mt-3" id="submitBtn">Submit</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- jQuery + Select2 -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@include('wms.partials-avail-js')

<script>
document.addEventListener("DOMContentLoaded", function () {
    let rowIndex = 1;

    function initSelect2(element) {
        element.select2({
            placeholder: "Select option...",
            allowClear: true,
            width: '100%'
        });
    }

    // Add Row
    $("#detailBody").on("click", ".addRow", function () {
        let newRow = $("#detailBody tr:first").clone(false, false);

        // reset cloned row
        newRow.find("select, input").each(function () {
            let name = $(this).attr("name");
            if(name){
                name = name.replace(/\d+/, rowIndex);
                $(this).attr("name", name).val('');
            }
        });

        newRow.find(".dynamicSelectTd").html('');

        $("#detailBody").append(newRow);
        rowIndex++;
    });

    // Remove Row
    $("#detailBody").on("click", ".removeRow", function () {
        if($("#detailBody tr").length > 1){
            $(this).closest("tr").remove();
        }
    });

    // Type change => build proper select
  // Type change => build proper select
$("#detailBody").on("change", ".typeSelect", function () {
    let row = $(this).closest("tr");
    let td = row.find(".dynamicSelectTd");
    let m = (row.find(".typeSelect").attr("name") || '').match(/details\[(\d+)\]/), idx = m ? m[1] : row.index();

    var t = $(this).val(), oid = row.find(".obReferenceSelect").val();
    if (t === 'Carton') td.html(wmsRefSelect(oid, 'carton', 'details[' + idx + '][cartoon_barcode]'));
    else if (t === 'Item') td.html(wmsRefSelect(oid, 'item', 'details[' + idx + '][product_id]'));
    else td.html('');
    initSelect2(td.find(".referenceSelect"));
});


    // Save selected name
    $("#detailBody").on("change", ".referenceSelect", function () {
        let name = $(this).find(':selected').text() || '';
        $(this).closest("td").find(".referenceNameInput").val(name);
    });

    // Save OB Reference No
    $("#detailBody").on("change", ".obReferenceSelect", function () {
        let docNo = $(this).find(':selected').data('no') || '';
        $(this).closest("tr").find(".obReferenceNoInput").val(docNo);
        $(this).closest("tr").find(".typeSelect").trigger("change");
    });
    $("#detailBody").on("change", ".wmsRef", function () {
        var max = parseFloat($(this).find(":selected").data("max")) || 0, q = $(this).closest("tr").find(".qtyInput");
        if (max) { q.attr("max", max).attr("min", 0).attr("step", "any"); if (!q.val() || parseFloat(q.val()) > max) q.val(max); }
    });
    // only orders with packed / picked goods not yet on a pallet or delivery
    document.querySelectorAll('#detailBody .obReferenceSelect').forEach(function (sel) { wmsOrderOptions(sel); });

    // Prevent double submit
    $("#palletForm").on("submit", function(){
        $("#submitBtn").prop("disabled", true);
    });
});
</script>

@endsection
