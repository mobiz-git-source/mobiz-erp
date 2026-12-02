@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Allowance View</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    

    @if($allowances->count())
    <div class="card-header">Allowance Details</div>
                            <div class="card-body">
                                <div class="table-responsive mb-4">
                                    <table class="table table-bordered">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Allowance </th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($allowances as $allow)
            <tr>
            <td>{{ $allow->allowanceMaster->name ?? 'N/A' }}</td>
            <td>{{ $allow->amount }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    
    </div>
            </div>
        </div>
    @else
    <p>No allowances found.</p>
    @endif
    </div>


                </div>
            </div>
        </div>
    </div>
</div>

@endsection
