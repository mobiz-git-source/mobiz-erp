@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Production Orders</h1></div><div class="mz-right"><a class="mz-hb" href="{{ url('material-request/orders') }}"><i class="mdi mdi-view-dashboard-outline"></i> Materials by order</a> <a class="mz-hb solid" href="{{ url('production-order/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{$message}}</p>
                        </div>
                    @endif
                    
                    @if($message = Session::get('error'))
                        <div class="alert alert-danger">
                            <p>{{$message}}</p>
                        </div>
                    @endif
                    <!-- Add this right after the success/error messages -->
<div class="row mb-4">
    <div class="col-md-4">
        <form method="GET" action="{{ url('list-production-order') }}">
            <div class="input-group">
                <input type="text" name="search" class="form-control" 
                       placeholder="Search production orders..." 
                       value="{{ $search ?? '' }}">
                <button class="btn btn-outline-primary" type="submit">
                    <i class="mdi mdi-magnify"></i>
                </button>
                @if($search ?? '')
                    <a href="{{ url('list-production-order') }}" class="btn btn-outline-secondary">
                        <i class="mdi mdi-close"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>
                    <p class="card-description"></p>
                    
                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Production No</th>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Produced Qty</th>
                                    <th>Location</th>
                                    <th>Materials</th>
                                    <th>Close Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($production))
                                    @foreach($production as $key=>$bm)
                                        <tr>
                                            <td>{{ ($production->currentPage() - 1) * $production->perPage() + $loop->iteration }}</td>
                                            <td class="name">{{ $bm->in_date }}</td>
                                            <td class="name">{{ $bm->invoice_no }}</td>
                                            <td>
                                                @foreach($bm->products as $product)
                                                    {{ $product->name }}
                                                @endforeach
                                            </td>
                                            <td>{{ $bm->quantity }}</td>
                                            <td>{{ $bm->produced_qty }}</td>
                                            <td>
                                                @foreach($bm->warehouse as $warehouse)
                                                    {{ $warehouse->name }}
                                                @endforeach
                                            </td>
                                            {{-- (2026-11-28) raw-material request status (Material requests) --}}
                                            @php $ms = ($mStatus ?? [])[$bm->id] ?? null; @endphp
                                            <td style="min-width:150px">
                                                @if($ms && $ms['materials'])
                                                    @php $lbl = ['none' => ['Not requested', '#b91c1c'], 'partly' => ['Partly requested', '#b45309'], 'requested' => ['Fully requested', '#1d4ed8'], 'issued' => ['Issued', '#047857']][$ms['status']] ?? ['', '#6b7280']; @endphp
                                                    <div style="font-size:.72rem;font-weight:800;color:{{ $lbl[1] }}">{{ $lbl[0] }}</div>
                                                    <div style="height:6px;border-radius:6px;background:#eef0f5;overflow:hidden;margin:3px 0" title="Requested {{ $ms['requested_pct'] }}%, issued {{ $ms['issued_pct'] }}%">
                                                        <div style="height:6px;width:{{ $ms['requested_pct'] }}%;background:#818cf8"></div>
                                                    </div>
                                                    <div style="font-size:.7rem;color:#6b7280">req. {{ $ms['requested_pct'] }}% · issued {{ $ms['issued_pct'] }}%</div>
                                                    @if($bm->close_status == 0 && !((float) $bm->quantity > 0 && (float) $bm->produced_qty >= (float) $bm->quantity) && $ms['pending_materials'] > 0)
                                                        <a href="{{ url('material-request/create') }}?order={{ $bm->id }}" style="font-size:.72rem;font-weight:800">Request pending →</a>
                                                    @endif
                                                @else
                                                    <span style="font-size:.72rem;color:#9ca3af">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($bm->close_status == 0 && (float) $bm->quantity > 0 && (float) $bm->produced_qty >= (float) $bm->quantity)
                                                    {{-- (2026-11-29) fully produced counts as closed for material requests --}}
                                                    <span style="color:#6b7280;" title="Produced quantity reached the order quantity">Completed</span>
                                                @elseif($bm->close_status == 0)
                                                    <span style="color: green;">Open</span>
                                                @else
                                                    <span style="color: red;">Close</span>
                                                @endif
                                            </td>
                                            <td>
                                                <a class="btn btnsmall btn-outline-secondary btn-icon-text" 
                                                   href="{{ url('production-order.view', $bm->id) }}">
                                                    View
                                                </a>
                                                <a class="btn btnsmall btn-outline-warning btn-icon-text" 
                                                   href="{{ url('production-order.edit', $bm->id) }}">
                                                    Edit
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="10" class="text-center">Sorry, No Records found!</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                        
                        <!-- Pagination Links -->
                        <!-- Pagination Links -->
<div class="d-flex justify-content-center mt-4">
    <nav aria-label="Page navigation">
        {{ $production->links('pagination::bootstrap-4') }}
    </nav>
</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection