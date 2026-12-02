@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Country requirements</h1><p>Time frame, payment terms and documents per country</p></div><div class="mz-right">@include('partials.back-link', ['url' => route('country.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{$message}}</p>
                        </div>
                    @endif

                    <p class="card-description"></p>

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Country Name</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            @if(count($country))
                                @foreach($country as $key => $c)
                                <tr id="{{ $c->id }}">
                                    <td>{{ 1 + $key }}</td>
                                    <td class="name">{{ $c->name }}</td>
                                    <td>
                                        <a class="btn btn-minier btn-warning btn-edit"
                                           href="{{ route('country.requirements.edit', $c->id) }}">
                                            <i class="fa fa-edit"></i> Add Requirements
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            @else
                                <tr><td colspan="3">Sorry, No Records found!</td></tr>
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