@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Product setup</h1><p>Product types: GL accounts and what each type tracks</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('productsetup.create') }}"><i class="mdi mdi-plus"></i> New product type</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    <br>

                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif
                    @php $badCount = collect($problems ?? [])->filter()->count(); @endphp
                    @if($badCount)
                        <div class="mz-alert err">{{ $badCount }} product type{{ $badCount > 1 ? 's have' : ' has' }} an account missing (marked below). Purchases / sales of products of {{ $badCount > 1 ? 'these types' : 'this type' }} cannot be posted until it is set: click <b>Edit</b>.</div>
                    @endif

                    <div class="table-responsive">

                        <table class="table table-bordered" id="value-table">

                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>COGS Required</th>
                                    <th>Inventory Required</th>
                                    <th>Inventory GL</th>
                                     <th>Cogs GL</th>
                                     <th>Scrap Sales GL</th>
                                    <th>Sellable</th>
                                    <th>Status</th>
                                    <th>Setup check</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($productsetups as $key => $setup)

                                    <tr>

                                        <td>{{ $key + 1 }}</td>

                                        <td>{{ $setup->name }}
                                            @if(!in_array($setup->name, \App\Http\Controllers\MobizErpController::PRODUCT_TYPES, true))
                                                <span class="badge badge-warning" title="Not one of the product types the system knows ({{ implode(', ', \App\Http\Controllers\MobizErpController::PRODUCT_TYPES) }}); products of this type are not treated as finished, raw material, by-product ...">unknown type</span>
                                            @endif
                                        </td>

                                        <td>
                                            {{ $setup->cogs_required ? 'Yes' : 'No' }}
                                        </td>

                                        <td>
                                            {{ $setup->inventory_required ? 'Yes' : 'No' }}
                                        </td>

                                        <td>
                                            {{ optional($setup->inventoryAccount)->name }}
                                        </td>
                                         <td>
                                            {{ optional($setup->cogsgl)->name }}
                                        </td>
                                        <td>
                                            {{ optional($setup->scrapSalesGl)->name }}
                                        </td>
                                        <td>
                                            {{ $setup->sellable ? 'Yes' : 'No' }}
                                        </td>

                                        <td>
                                            {{ $setup->is_active ? 'Active' : 'Inactive' }}
                                        </td>
                                        <td>
                                            @if(!empty($problems[$setup->id]))
                                                @foreach($problems[$setup->id] as $pr)<div style="color:#b4192b;font-size:.78rem;font-weight:600;white-space:normal;min-width:180px"><i class="mdi mdi-alert-circle-outline"></i> {{ $pr }}</div>@endforeach
                                            @else
                                                <span style="color:#1f9e8c;font-weight:700">✓ OK</span>
                                            @endif
                                        </td>
                                           <td>
                                            <a href="{{ route('productsetup.edit', $setup->id) }}"
                                               class="btn btn-sm btn-primary">
                                                <i class="mdi mdi-pencil"></i> Edit
                                            </a>
                                        </td>

                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="11" class="text-center">
                                            No Data Found
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>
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