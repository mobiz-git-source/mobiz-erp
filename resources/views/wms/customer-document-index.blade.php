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
          <h4 class="card-title">Customs Documents</h4>
  <div class="col-12 heading text-right" >
     <a href="{{ route('customer-document.create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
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
                  <th>#</th>
                  <th>Gate Pass </th>
                  <th>Doc Number</th>
                  <th>Customer</th>
                  <th>Bill Type</th>
                  <th>Date</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($documents as $key => $doc)
                  <tr>
                    <td>{{ $key+1 }}</td>
                    <td>{{ $doc->gate_pass_no }}</td>
                    <td>{{ $doc->doc_number }}</td>
                    <td>{{ $doc->customer->name ?? '-' }}</td>
                    <td>{{ $doc->bill_type }}</td>
                    <td>{{ $doc->document_date }}</td>
                    <td>
                      @if($doc->status == 1)
                        <span class="badge bg-success">Active</span>
                      @else
                        <span class="badge bg-danger">Inactive</span>
                      @endif
                    </td>
                    <td>
                      <a href="{{ route('customer-document.edit', $doc->id) }}" class="btn btn-sm btn-warning">Edit</a>
                        <a href="{{ route('customer-document.show', $doc->id) }}" class="btn btn-info btn-sm">View</a>

                      <form action="{{ route('customer-document.destroy', $doc->id) }}" method="POST" style="display:inline-block;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                      </form>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7" class="text-center">No records found</td>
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
$(document).ready( function () {
    $('#value-table').DataTable();
});
</script>
@endsection