@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flashErrors' => true])
    <div class="col-lg-12 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <h4 class="card-title">Item Master List</h4>
<div class="col-md-12 text-right">
          <a href="{{ route('item-master.create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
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
                  <th>ID</th>
                  <th>Name</th>
                  <th>Category</th>
                  <th>Sub Category</th>
                  <th>Customer</th>
                
                  <th>Base Unit</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($products as $index =>  $product)
                  <tr>
                     <td>{{ $index + 1 }}</td>
                    <td>{{ $product->name }}</td>
                    <td>{{ $product->categoryy->name }}</td>
                    <td>{{ $product->subcatgory->name }}</td>
                    <td>{{ $product->customer->name }}</td>
                    <td>{{ $product->units->name }}</td>
                    <td>@if($product->status==0) <label class="btn btn-danger">Non Active</label>@else<lable class="btn btn-success">Active</label> @endif</td>
</td>
                    
                   
                  
                 
                    <td>
                      <a href="{{ route('item-master.edit', $product->id) }}" class="btn btn-sm btn-info">Edit</a>
                      <form action="{{ route('item-master.destroy', $product->id) }}" method="POST" style="display:inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                      </form>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="9" class="text-center">No Products Found</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="mt-3">
            {{ $products->links() }}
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
} );
</script>
@endsection
