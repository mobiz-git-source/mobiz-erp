@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Payment channels</h1><p>Card, wallet and gateway channels with their commission</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('payment-channels.create') }}"><i class="mdi mdi-plus"></i> New channel</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                     
                    <div class="table-responsive">
                        <table class="table" id="value-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Channel Name</th>
                                    <th>Type</th>
                                    <th>Provider</th>
                                    <th>Supplier</th>
                                    <th>Bank</th>
                                    <th>Commission %</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($paymentChannels as $key=> $channel)
                                    <tr>
                                         <td>{{1+$key}}</td>
                                        <td>{{ $channel->channel_name }}</td>
                                        <td>
                                            {{ $channel->channel_type }}
                                        </td>
                                        <td>{{ $channel->provider_name ?? '-' }}</td>
                                        <td>{{ $channel->supplier->name ?? '-' }}</td>
                                        <td>{{ $channel->bank->bank_name ?? '-' }}</td>
                                        <td>{{ $channel->commission_percent }}%</td>
                                        <td>
                                            @if($channel->is_active)
                                                <span class="badge badge-success">Active</span>
                                            @else
                                                <span class="badge badge-danger">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                       
                                            <a href="{{ route('payment-channels.edit', $channel->id) }}" 
                                               class="btn btn-primary btn-sm" title="Edit">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            <form action="{{ route('payment-channels.destroy', $channel->id) }}" 
                                                  method="POST" style="display: inline-block;">
                                                @csrf
                                                @method('DELETE')
                                                    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                                                <button type="submit" class="btn btn-danger btn-sm" 
                                                        title="Delete" 
                                                        onclick="return confirm('Are you sure?')">
                                                    <i class="fa fa-trash"></i>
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
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
@endsection