@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav')
    <div class="col-12 grid-margin createtable">

    <div class="card">

      <div class="card-body">
        <h4 class="card-title">Tariff List</h4>
         <div class="col-12 col-md-12 col-sm-12 col-xs-12  heading  text-right">
                    <a href="{{ route('tariff.create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
                    </div>

        @if(session('success'))
          <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
          <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
         @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif


        <div class="table-responsive">
          <table  class="table table-hover" id="value-table">
            <thead>
              <tr>
                <th>Reference</th>
                <th>Customer</th>
                <th>Charge</th>
                <th>Type</th>
                <th>Basis</th>
                <th>Rate</th>
                <th>Storage Type</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($tariffs as $tariff)
                <tr>
                  <td>{{ $tariff->reference_no }}</td>
                  <td>{{ $tariff->customer->name ?? '' }}</td>
                  <td>{{ $tariff->charge->name ?? '' }}</td>
                  <td>{{ $tariff->type }}</td>
                  <td>{{ $tariff->basis }}</td>
                  <td>{{ $tariff->rate }}</td>
                  <td>{{ $tariff->storage_type }}</td>
                  <td>{{ $tariff->status ? 'Active' : 'Inactive' }}</td>
                  <td>
                    <a href="{{ route('tariff.edit', $tariff->id) }}" class="btn btn-sm btn-warning">Edit</a>
                    <a href="{{ route('wms.tariff.rules', $tariff->id) }}" class="btn btn-sm btn-primary">Rules &amp; slabs</a>
                    <form action="{{ route('tariff.destroy', $tariff->id) }}" method="POST" style="display:inline-block;">
                      @csrf @method('DELETE')
                        <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                      <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this tariff?')">Delete</button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="9">No tariffs found.</td></tr>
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
