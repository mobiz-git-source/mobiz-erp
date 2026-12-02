@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>P&L GL links</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('pl-builder.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="card-header">GL Link — {{ $header->title }}</div>
 <div class="col-md-12 heading text-right">
        
    </div>
                    <form action="{{ route('pl-builder.gl-links.store', $header->id) }}" method="POST" id="gl-links-form">
                        @csrf
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        @foreach ($header->children as $child)
                            @if ($child->type == 'gl_group')
                                <div class="mb-4 p-3 border rounded gl-section" data-section-id="{{ $child->id }}">
                                    <h5>{{ $child->title }}</h5>
@php
    $groupedGLs = $gls->groupBy('classification');
@endphp
                                    {{-- GL Multi-select --}}
                                    <div class="form-group">
                                        <label>Select GL Accounts</label>
                                       <select name="gl_links[{{ $child->id }}][gl_ids][]" 
        class="form-control gl-select" 
        multiple
        data-section="{{ $child->id }}">
    @foreach ($groupedGLs as $classification => $accounts)
        <optgroup label="{{ $classification }}">
            @foreach ($accounts as $gl)
                <option value="{{ $gl->id }}"
                        data-code="{{ $gl->code }}"
                        data-name="{{ $gl->name }}"
                        @if($child->gl_links->pluck('gl_id')->contains($gl->id)) selected @endif>
                    {{ $gl->Code }} - {{ $gl->name }}
                </option>
            @endforeach
        </optgroup>
    @endforeach
</select>
                                    </div>

                                    {{-- GL Effect Rows Container --}}
                                    <div class="gl-effects-container mt-3" id="effects-{{ $child->id }}">
                                        <h6>GL Effects:</h6>
                                        @foreach ($child->gl_links as $link)
                                            <div class="row mb-2 effect-row" data-gl-id="{{ $link->gl_id }}">
                                                <div class="col-md-6 col-6">
                                                    <input type="hidden" name="gl_links[{{ $child->id }}][gl_id][]" value="{{ $link->gl_id }}">
                                                    <div class="d-flex align-items-center h-100">
                                                        <span class="gl-name-text">{{ $link->gl_account->name }}-{{ $link->gl_account->Code }}</span>
                                                    </div>
                                                </div>
                                                <div class="col-md-6 col-6">
                                                    <select name="gl_links[{{ $child->id }}][effect][]" class="form-control form-control-sm">
                                                        <option value="positive" {{ $link->effect == 'positive' ? 'selected' : '' }}>Positive</option>
                                                        <option value="negative" {{ $link->effect == 'negative' ? 'selected' : '' }}>Negative</option>
                                                    </select>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                </div>
                            @endif
                        @endforeach

                        <button type="submit" class="btn btn-success">Save Links</button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize Select2 for multi-select
    $('.gl-select').select2({
        placeholder: 'Select GL Accounts',
        allowClear: true,
        width: '100%'
    });

    // Handle GL selection change
    $('.gl-select').on('change', function() {
        var $select = $(this);
        var sectionId = $select.data('section');
        var selectedValues = $select.val() || [];
        var effectsContainer = $('#effects-' + sectionId);
        
        // Clear existing rows
        effectsContainer.find('.effect-row').remove();
        
        // Add rows for selected GLs
        selectedValues.forEach(function(glId) {
            var glName = '';
            
            // Find GL name from selected option
            $select.find('option[value="' + glId + '"]').each(function() {
                glName = $(this).text();
                return false; // break the loop
            });
            
            // Get existing effect if any
            var existingEffect = 'positive'; // default
            
            // Create new row
            var rowHtml = `
                <div class="row mb-2 effect-row" data-gl-id="${glId}">
                    <div class="col-md-6 col-6">
                        <input type="hidden" name="gl_links[${sectionId}][gl_id][]" value="${glId}">
                        <div class="d-flex align-items-center h-100">
                            <span class="gl-name-text text-truncate" title="${glName}">${glName}</span>
                        </div>
                    </div>
                    <div class="col-md-6 col-6">
                        <select name="gl_links[${sectionId}][effect][]" class="form-control form-control-sm">
                            <option value="positive">Positive</option>
                            <option value="negative">Negative</option>
                        </select>
                    </div>
                </div>
            `;
            
            effectsContainer.append(rowHtml);
        });
        
        // If no GLs selected, hide the container
        if (selectedValues.length === 0) {
            effectsContainer.find('h6').nextAll().remove();
        }
    });

    // Trigger change on page load to initialize rows for already selected GLs
    $('.gl-select').each(function() {
        if ($(this).val() && $(this).val().length > 0) {
            $(this).trigger('change');
        }
    });
});
</script>
<style>
.select2-container--default .select2-selection--multiple {
    border: 1px solid #ced4da;
    border-radius: 4px;
    min-height: 42px;
}
.select2-container .select2-selection--multiple .select2-selection__rendered {
    display: block;
}
.select2-container .select2-selection--multiple .select2-selection__choice {
    margin-top: 6px;
    margin-bottom: 2px;
}
.effect-row {
    padding: 8px;
    background: #f8f9fa;
    border-radius: 4px;
    border: 1px solid #e9ecef;
    align-items: center;
}
.gl-name-text {
    font-weight: 500;
    color: #495057;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    display: inline-block;
    max-width: 100%;
}
.effect-row .col-md-6 {
    padding-left: 8px;
    padding-right: 8px;
}
.form-control-sm {
    height: calc(1.8125rem + 2px);
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}
</style>
@endsection