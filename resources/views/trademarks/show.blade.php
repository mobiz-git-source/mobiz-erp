@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Trademark Details</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('trademarks.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        
                        
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-bordered">
                                
                                <tr>
                                    <th>Trademark Name:</th>
                                    <td>{{ $trademark->trademark ??'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Customer:</th>
                                    <td>{{ $trademark->customer->name ?? 'N/A' }}</td>
                                </tr>
                                 <tr>
                                    <th>Applicant:</th>
                                    <td>{{ $trademark->applicant_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Class:</th>
                                    <td>{{ $trademark->classMaster->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Country:</th>
                                    <td>{{ $trademark->country->name ??'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="40%">Status:</th>
                                    <td>
                                        <span class="badge badge-{{ $trademark->status == 'Registered' ? 'success' : ($trademark->status == 'Expired' ? 'danger' : 'warning') }}">
                                            {{ $trademark->status }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Application Number:</th>
                                    <td>{{ $trademark->application_no ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Application Date:</th>
<td>
    {{ $trademark->application_date 
        ? $trademark->application_date->format('d-m-Y') 
        : 'N/A' 
    }}
</td>
                                </tr>
                                <tr>
                                    <th>Renewal Date:</th>
                                    <td>{{ $trademark->renewal_date ? $trademark->renewal_date->format('d-m-Y') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Created By:</th>
                                    <td>{{ $trademark->user->name ?? 'N/A' }}</td>
                                </tr>
                                <!-- <tr>
                                    <th>Created On:</th>
                                    <td>{{ $trademark->created_at->format('d-m-Y H:i:s') }}</td>
                                </tr> -->
                            </table>
                        </div>
                    </div>

                    <div class="mt-4">
                       
                        <a href="{{ route('trademarks.index') }}" class="btn btn-secondary">
                            <i class="mdi mdi-arrow-left"></i> Back to List
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection