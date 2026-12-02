@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>P&L builder</h1><p>Profit and loss layouts</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('pl-builder.create') }}"><i class="mdi mdi-plus"></i> New layout</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
    <div class="card-title">P&L Builder
    <div class="col-md-12 text-right">
          
</div>
</div>

    <table class="table" id="value-table">
        <thead>
            <tr>
                <th>Header</th>
                <th>Formula</th>
                <th>Sequence</th>
                <th>GL Links</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($sections as $sec)
                <tr>
                    <td>{{ $sec->title }}</td>
<td>
    @if($sec->formulaChild)
        {{ $sec->formulaChild->title }} = {{ $sec->formulaChild->formula }}
    @endif
</td>     
  <td>{{ $sec->sequence }}</td>               <td>
                        
                        <a href="{{ route('pl-builder.gl-links', $sec->id) }}" class="btn btn-sm btn-primary">
                            Add GL Links
                        </a>
                    </td>
                    <td> <a href="{{ route('pl-builder.edit', $sec->id) }}" class="btn btn-warning btn-sm">
            Edit
        </a></td>
                </tr>
            @endforeach
        </tbody>

    </table>
</div>
@endsection
@section('script')
<script>
  $(document).ready(function () {
    $('#value-table').DataTable({
        paging: false,        // Disable pagination
        info: false,          // Hide "Showing x of y entries"
        lengthChange: false,  // Hide page length dropdown
        ordering: true,       // Keep sorting
        searching: true,      // Show search box
        responsive: true
    });
});
</script>
@endsection