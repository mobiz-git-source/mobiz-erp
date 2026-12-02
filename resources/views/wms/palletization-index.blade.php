@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flashErrors' => true])
    <div class="col-12 grid-margin">
      <div class="card">
        <div class="card-body">

          <div class="row">
            <div class="col-md-6">
              <h4 class="card-title">Palletizations</h4>
            </div>
            <div class="col-md-6 text-right">
              <a href="{{ route('palletizations.create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
            </div>
          </div>

          @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif
          @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
          @endif

          <div class="table-responsive">
            <table class="table table-hover" id="value-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Pallet No</th>
                  <th>Length</th>
                  <th>Width</th>
                  <th>Height</th>
                  <th>Weight</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($palletizations as $index => $pallet)
                <tr>
                  <td>{{ $index + 1 }}</td>
                  <td>{{ $pallet->pallet_no }}</td>
                  <td>{{ $pallet->length }}</td>  
                  <td>{{ $pallet->width }}</td>
                  <td>{{ $pallet->height }}</td>
                  <td>{{ $pallet->weight }}</td>
                  
                  <td>
                    @if($pallet->status == 1)
                      <span class="badge badge-warning">Progress</span>
                    @elseif($pallet->status == 2)
                      <span class="badge badge-success">Complete</span>
                    @else
                      <span class="badge badge-secondary">Unknown</span>
                    @endif
                  </td>

                  <td>
                    @if($pallet->status == 1)
                    <a class="btn btn-minier btn-warning btn-edit btn-sm" href="{{ route('palletizations.edit', $pallet->id) }}"><i class="fa fa-edit"></i></a>
                    @endif
                    <a href="{{ route('palletizations.view', $pallet->id) }}" class="btn btn-info btn-sm">View</a>
                                    
                    <form action="{{ route('palletizations.destroy', $pallet->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Are you sure?');">
                      @csrf
                      @method('DELETE')
                          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                      <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                    </form>
                  </td>
                </tr>
                @endforeach
              </tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

@endsection
