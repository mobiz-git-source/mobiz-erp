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
                            <div class="wk-head"><h4 class="card-title">Edit Palletization</h4><div class="wk-back">@include('partials.back-link', ['url' => route('palletizations.index')])</div></div>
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

                            <form id="palletForm" action="{{ route('palletizations.update', $palletization->id) }}" method="POST">
                                @csrf
                                @method('PUT')
            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                                <!-- Header Section -->
                                <div class="card p-3 mb-3">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <label>Pallet No</label>
                                            <input type="text" name="pallet_no" class="form-control" 
                                                value="{{ old('pallet_no', $palletization->pallet_no) }}" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label>Length</label>
                                            <input type="number" name="length" class="form-control" 
                                                value="{{ old('length', $palletization->length) }}" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label>Width</label>
                                            <input type="number" name="width" class="form-control" 
                                                value="{{ old('width', $palletization->width) }}" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label>Height</label>
                                            <input type="number" name="height" class="form-control" 
                                                value="{{ old('height', $palletization->height) }}" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label>Weight</label>
                                            <input type="number" name="weight" class="form-control" 
                                                value="{{ old('weight', $palletization->weight) }}" required>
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
                                            @foreach($palletization->details as $i => $d)
                                                <tr>
                                                    <td>
                                                        <select name="details[{{ $i }}][ob_reference_id]" class="form-control obReferenceSelect" required>
                                                            <option value="">-- Select --</option>
                                                            @foreach($outboundMasters as $ob)
                                                                <option value="{{ $ob->id }}" 
                                                                    data-no="{{ $ob->doc_number }}"
                                                                    {{ $d->ob_reference_id == $ob->id ? 'selected' : '' }}>
                                                                    {{ $ob->doc_number }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <input type="hidden" name="details[{{ $i }}][ob_reference_no]" 
                                                            value="{{ $d->ob_reference_no }}" 
                                                            class="obReferenceNoInput">
                                                    </td>
                                                    <td>
                                                        <select name="details[{{ $i }}][type]" class="form-control typeSelect" required>
                                                            <option value="">-- Select --</option>
                                                            <option value="Carton" {{ $d->type == 'Carton' ? 'selected' : '' }}>Carton</option>
                                                            <option value="Item" {{ $d->type == 'Item' ? 'selected' : '' }}>Item</option>
                                                        </select>
                                                    </td>
                                                    <td class="dynamicSelectTd">
                                                        @if($d->type == 'Carton')
                                                            <select name="details[{{ $i }}][cartoon_barcode]" class="form-control referenceSelect" required>
                                                                <option value="">-- Select Carton --</option>
                                                                @foreach($cartons as $c)
                                                                    <option value="{{ $c->cartoon_barcode }}" 
                                                                        {{ $d->barcode == $c->cartoon_barcode ? 'selected' : '' }}>
                                                                        {{ $c->cartoon_barcode }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        @elseif($d->type == 'Item')
                                                            <select name="details[{{ $i }}][product_id]" class="form-control referenceSelect" required>
                                                                <option value="">-- Select Product --</option>
                                                                @foreach($products as $p)
                                                                    <option value="{{ $p->id }}" 
                                                                        {{ $d->item_id == $p->id ? 'selected' : '' }}>
                                                                        {{ $p->name ?? '' }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <input type="number" name="details[{{ $i }}][qty]" 
                                                            class="form-control qtyInput" 
                                                            value="{{ $d->qty }}" required>
                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-danger btn-sm removeRow">x</button>
                                                        <button type="button" class="btn btn-success btn-sm addRow">+</button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                            <div class="mt-3 d-flex gap-2">
            <!-- Update Form -->
            <form id="palletForm" action="{{ route('palletizations.update', $palletization->id) }}" method="POST">
                @csrf
                @method('PUT')
                <button type="submit" class="btn btn-primary" id="submitBtn">Update</button>
            </form>

            <!-- Complete Form -->
            <form action="{{ route('palletizations.complete', $palletization->id) }}" method="POST">
                @csrf
                <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                <button type="submit" class="btn btn-success"
                    onclick="return confirm('Are you sure you want to mark this palletization as complete?')">
                    Complete
                </button>
            </form>
        </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- jQuery + Select2 -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <script>
        document.addEventListener("DOMContentLoaded", function () {
            let rowIndex = {{ $palletization->details->count() }};

            // Apply select2 only on Product/Carton dropdowns
            function initReferenceSelect(element) {
                element.select2({
                    placeholder: "Search...",
                    allowClear: true,
                    width: '100%'
                });
            }

            // Init existing reference selects
            $(".referenceSelect").each(function () {
                initReferenceSelect($(this));
            });

            // Add Row
            $("#detailBody").on("click", ".addRow", function () {
                let newRow = $("#detailBody tr:first").clone(false, false);

                newRow.find("select, input").each(function () {
                    let name = $(this).attr("name");
                    if (name) {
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

            // Type change => build proper select (with search enabled)
            $("#detailBody").on("change", ".typeSelect", function () {
                let row = $(this).closest("tr");
                let td = row.find(".dynamicSelectTd");
                let idx = row.index();

                td.empty();

                if ($(this).val() === "Carton") {
            td.html(`
                <select name="details[${idx}][cartoon_barcode]" class="form-control referenceSelect" required>
                    <option value="">-- Select Carton --</option>
                    @foreach($cartons as $c)
                        <option value="{{ $c->cartoon_barcode }}">{{ $c->cartoon_barcode }}</option>
                    @endforeach
                </select>
            `);

            // Remove any old product_id field
            row.find("select[name*='[product_id]']").remove();

        } else if ($(this).val() === "Item") {
            td.html(`
            <select name="details[${idx}][product_id]" class="form-control referenceSelect" required>
                        @foreach($products as $np)
                                @php
                                $packed = \App\Models\WmsPackingDetail::where('item_id',$np->item_id)
                                            ->whereHas('packingMaster', function($q) use ($np){
                                                $q->where('picking_master_id', $np->picking_master_id);
                                            })
                                            ->sum('qty');
                                $remaining = $np->qty - $packed;
                                @endphp
                                <option value="{{ $np->item_id }}" data-remaining="{{ $remaining }}">
                                    {{ $np->item->name  }} 
                                </option>
                            @endforeach
                    </select>
            `);

            // Remove any old cartoon_barcode field
            row.find("select[name*='[cartoon_barcode]']").remove();
        }


                // Re-init search select2
                initReferenceSelect(td.find(".referenceSelect"));
            });

            // Save OB Reference No
            $("#detailBody").on("change", ".obReferenceSelect", function () {
                let docNo = $(this).find(':selected').data('no') || '';
                $(this).closest("tr").find(".obReferenceNoInput").val(docNo);
            });

            // Prevent double submit
            $("#palletForm").on("submit", function(){
                $("#submitBtn").prop("disabled", true);
            });
        });
        </script>

        <script>
        document.addEventListener("DOMContentLoaded", function () {
            $("#completeBtn").on("click", function () {
                if (confirm("Are you sure you want to mark this palletization as complete?")) {
                    $("#completeForm").submit();
                }
            });
        });
        </script>

        @endsection
