@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Trademarks</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('trademarks.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        
                        
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-striped" id="value-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Trademark</th>
                                    <th>Customer</th>
                                    <th>Applicant Name</th>
                                    <th>Class</th>
                                    <th>Country</th>
                                    <th>Status</th>
                                    <th>Application No</th>
                                    <th>Application Date</th>
                                    <th>Renewal Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($trademarks as $key=>$trademark)
                                <tr>
                                    <td>{{1+$key}}</td>
                                    <td>{{ $trademark->trademark }}</td>
                                    <td>{{ $trademark->customer->name ?? 'N/A' }}</td>
                                     <td>{{ $trademark->applicant_name ?? 'N/A' }}</td>
                                    <td>{{ $trademark->classMaster->name ?? 'N/A' }}</td>
                                    <td>{{ $trademark->country->name ?? 'N/A' }}</td>
                                    <td>
                                        @php
                                            $badgeClass = 'warning'; // Default for New status
                                            
                                            if($trademark->status == 'Registered') {
                                                $badgeClass = 'success';
                                            } elseif($trademark->status == 'Expired') {
                                                $badgeClass = 'danger';
                                            } elseif($trademark->status == 'Applied') {
                                                $badgeClass = 'primary';
                                            } elseif($trademark->status == 'Published') {
                                                $badgeClass = 'info';
                                            } elseif($trademark->status == 'Under Examination') {
                                                $badgeClass = 'secondary';
                                            }
                                        @endphp
                                        <span class="badge badge-{{ $badgeClass }}">
                                            {{ $trademark->status }}
                                        </span>
                                    </td>
                                    <td>{{ $trademark->application_no ?? 'N/A' }}</td>
                                    <td>
                                        @if($trademark->application_date)
                                            {{ $trademark->application_date->format('d-m-Y') }}
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td>{{ $trademark->renewal_date ?? 'N/A' }}</td>

                                    <td>
                                        <a href="{{ route('trademarks.show', $trademark) }}" class="btn btn-info btn-sm" title="View">
                                            <i class="mdi mdi-eye"></i>
                                        </a>
                                        <a href="{{ route('trademark.edit', $trademark) }}" class="btn btn-warning btn-sm" title="Edit">
                                            <i class="mdi mdi-pencil"></i>
                                        </a>
                                        <form action="{{ route('trademarks.destroy', $trademark) }}" method="POST" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                                               <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                                            <button type="submit" class="btn btn-danger btn-sm" title="Delete" onclick="return confirm('Are you sure?')">
                                                <i class="mdi mdi-delete"></i>
                                            </button>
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

@section('script')
<script>
$(document).ready(function () {
    $('#value-table').DataTable({
      
        ordering: true,
        searching: true,
        columnDefs: [
            { orderable: false, targets: [8] } // Make actions column not sortable
        ]
    });
});
</script>
@endsection