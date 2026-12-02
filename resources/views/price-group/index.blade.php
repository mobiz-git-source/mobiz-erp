@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Price groups</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('price-group.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Name</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($priceGroup))
                                    @foreach($priceGroup as $key=>$pri)
                                        <tr id="{{ $pri->id }}">
                                            <td>{{ 1 + $key }}</td>
                                            <td class="name">{{ $pri->name }}</td>
                                            <td>
                                                <a class="btn btn-minier btn-warning btn-edit" href="{{ route('price_groups.edit', $pri->id) }}">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                                 <a class="btn btn-minier btn-info" href="{{ route('price-groups.link-routes', $pri->id) }}">
                                                     Link Routes
                                                </a>
                                           
    <a href="{{ route('price-groups.link-customer', $pri->id) }}" class="btn btn-sm btn-primary">
        <i class="fa fa-users"></i> Link Customers
    </a>
    <a href="{{ route('price-groups.link-customer-groups', $pri->id) }}" class="btn btn-sm btn-warning">
        <i class="fa fa-users"></i> Link Customer Groups
    </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="3">Sorry, No Records found!</td>
                                    </tr>
                                @endif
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
<!-- Include jQuery -->


<script>
  $(document).ready( function () {
    $('#value-table').DataTable();
});
</script>
@endsection
