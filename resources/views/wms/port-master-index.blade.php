@extends('layouts.layout')

@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            <h4 class="card-title">Port List</h4>
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                            <a href="{{ route('portmasters.create') }}" class="newicon">
                                <i class="mdi mdi-new-box"></i>
                            </a>
                        </div>
                    </div>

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
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($ports))
                                    @foreach($ports as $key => $port)
                                    <tr id="{{ $port->id }}">
                                        <td>{{ 1 + $key }}</td>
                                         <td class="name">{{ $port->code }}</td>
                                        <td class="name">{{ $port->name }}</td>
                                        <td>
                                            <form action="{{ route('portmasters.destroy', $port->id) }}" method="POST" style="display:inline-block;">
                                                <a class="btn btn-minier btn-warning btn-edit" href="{{ route('portmasters.edit', $port->id) }}">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                                @csrf
                                                @method('DELETE')
                                                    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                                                <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure?')">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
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
<script>
    $(document).ready(function () {
        $('#value-table').DataTable();
    });
</script>
@endsection
