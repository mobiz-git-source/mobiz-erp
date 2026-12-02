{{-- VAS create / edit form (shared). $vas = null on create. --}}
@php
    $isEdit  = !empty($vas);
    $packIds = collect($activities ?? [])->filter(fn ($a) => \App\Http\Controllers\MobizErpController::production_isPackingValue($a->is_packing ?? null))->pluck('id')->map(fn ($v) => (string) $v)->values();
    $q3      = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');
@endphp
<style>
    .vas-form .vas-rowname { font-weight:600; }
    .vas-form .vas-hint { font-size:12px; color:var(--pf-muted); margin-top:8px; }
    .vas-form .vas-pack { display:none; margin-left:6px; }
    .vas-form .vas-pack.on { display:inline-block; }
    .vas-form .pf-table input.pf-num { max-width:150px; margin-left:auto; }
    .vas-form .nav-link.text-danger { color:#dc3545 !important; border-bottom-color:#dc3545 !important; }
    .vas-form input[type=number]::-webkit-inner-spin-button, .vas-form input[type=number]::-webkit-outer-spin-button { -webkit-appearance:none; margin:0; }
    .vas-form input[type=number] { -moz-appearance:textfield; }
</style>

<div class="pf-toolbar">
    <div class="pf-title">
        <h4 class="card-title" style="margin:0;">{{ $isEdit ? 'Edit VAS' : 'New VAS' }}</h4>
        <span class="pf-status s-1">Pending</span>
    </div>
    @include('partials.back-link', ['url' => route('vas.list'), 'label' => 'VAS list'])
</div>

@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
@if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if (session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif

<form id="vasForm" action="{{ $isEdit ? route('vas.update', $vas->id) : route('vas.store') }}" method="post">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="pf-header">
        <div class="pf-grid">
            <div class="pf-field span-2">
                <label>VAS No</label>
                <input type="text" class="form-control pf-highlight" value="{{ $isEdit ? $vas->invoice_no : 'New' }}" readonly>
            </div>
            <div class="pf-field span-4">
                <label class="required">VAS Definition</label>
                <select class="form-control" name="vas_definition_id" id="vas_definition_id" required>
                    <option value="">Select VAS definition</option>
                    @foreach($vasDefinitions as $definition)
                        <option value="{{ $definition->id }}" {{ (string) old('vas_definition_id', $vas->vas_definition_id ?? '') === (string) $definition->id ? 'selected' : '' }}>
                            {{ $definition->name }} ({{ $definition->code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="pf-field span-2">
                <label class="required">VAS Date</label>
                <input type="date" class="form-control" name="vas_date" required
                       value="{{ old('vas_date', $isEdit ? \Carbon\Carbon::parse($vas->vas_date)->toDateString() : date('Y-m-d')) }}">
            </div>
            <div class="pf-field span-2">
                <label>Location</label>
                <select class="form-control" name="location_store_id" id="location_store_id">
                    @if($isEdit)
                        <option value="">—</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" {{ (string) $vas->location_store_id === (string) $location->id ? 'selected' : '' }}>{{ $location->name }}</option>
                        @endforeach
                    @else
                        <option value="">From the definition</option>
                    @endif
                </select>
            </div>
            <div class="pf-field span-2">
                <label>Activity <span class="pf-pill vas-pack" id="vasPackPill">Packing · labels</span></label>
                <select class="form-control" name="vas_activity_id" id="vas_activity_id">
                    @if($isEdit)
                        <option value="">—</option>
                        @foreach($activities as $activity)
                            <option value="{{ $activity->id }}" {{ (string) $vas->vas_activity_id === (string) $activity->id ? 'selected' : '' }}>{{ $activity->name }}</option>
                        @endforeach
                    @else
                        <option value="">From the definition</option>
                    @endif
                </select>
            </div>
            <div class="pf-field span-2">
                <label>Batch No</label>
                <input type="text" class="form-control" name="batch_no" maxlength="50" value="{{ old('batch_no', $vas->batch_no ?? '') }}" placeholder="Auto (VAS date)">
            </div>
            <div class="pf-field" style="grid-column: span 10;">
                <label>Remarks</label>
                <input type="text" class="form-control" name="remarks" maxlength="1000" value="{{ old('remarks', $vas->remarks ?? '') }}" placeholder="Optional">
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs" role="tablist">
        <li class="nav-item"><a class="nav-link active" id="consumed-tab" data-toggle="tab" href="#consumed" role="tab"><i class="mdi mdi-package-variant"></i> Consumed</a></li>
        <li class="nav-item"><a class="nav-link" id="produced-tab" data-toggle="tab" href="#produced" role="tab"><i class="mdi mdi-package-up"></i> Produced</a></li>
    </ul>
    <div class="tab-content">
        @foreach(['consumed' => $isEdit ? $vas->consumedProducts : collect(), 'produced' => $isEdit ? $vas->producedProducts : collect()] as $kind => $lines)
            <div class="tab-pane fade {{ $kind === 'consumed' ? 'show active' : '' }}" id="{{ $kind }}" role="tabpanel">
                <table class="table pf-table">
                    <thead>
                        <tr><th>Item</th><th class="col-unit">Unit</th><th class="num-col">Planned</th><th class="num-col" style="width:180px;">Actual</th></tr>
                    </thead>
                    <tbody id="{{ $kind }}TableBody">
                        @forelse($lines as $line)
                            <tr>
                                <td class="vas-rowname">{{ $line->product->name ?? ('#' . $line->product_id) }}
                                    <input type="hidden" name="{{ $kind }}_product_id[]" value="{{ $line->product_id }}"></td>
                                <td>{{ $line->unit->name ?? '' }}
                                    <input type="hidden" name="{{ $kind }}_unit_id[]" value="{{ $line->unit_id }}"></td>
                                <td class="num-col">{{ $q3($line->planned_quantity) }}
                                    <input type="hidden" name="{{ $kind }}_planned_qty[]" value="{{ $line->planned_quantity }}"></td>
                                <td class="num-col"><input type="number" step="0.001" min="0" class="form-control pf-num" name="{{ $kind }}_actual_qty[]" value="{{ $q3($line->actual_quantity) }}" required></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="pf-empty">Select a VAS definition to load the items</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
    <div class="vas-hint" id="vasLabelHint" style="display:none;">
        <i class="mdi mdi-printer"></i> Packing activity: labels for finished produced items are sent to the printer when you save
        (batch {{ $isEdit && $vas->batch_no ? $vas->batch_no : 'from the VAS date' }}, expiry VAS date + 364 days). Saving again updates labels not printed yet.
    </div>

    <div class="submitbutton">
        <button type="submit" class="btn btn-primary" id="submitBtn"><i class="mdi mdi-content-save"></i> {{ $isEdit ? 'Update' : 'Save' }}</button>
        <a href="{{ route('vas.list') }}" class="btn btn-light">Cancel</a>
        @if($isEdit)
            <a href="{{ route('vas.confirm.page', $vas->id) }}" class="btn btn-success" style="margin-left:auto !important;"><i class="mdi mdi-check-circle-outline"></i> Go to confirm</a>
        @endif
    </div>
</form>
