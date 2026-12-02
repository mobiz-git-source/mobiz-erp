@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales quotation</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('sales-quotation/list') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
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
                                    <th>#</th>
                                    <th>Product</th>
                                    <th>Unit</th>
                                    <th>Quantity</th>
                                    <th>Rate</th>
                                    <th>Amount</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($posSalesDetail))
                                    @foreach($posSalesDetail as $key=>$detail)
                                    <tr>
                                        <td>{{ $key+1 }}</td>
                                        {{-- Option 1: If using relationships properly --}}
                                        <td class="name">
                                            {{ $detail->product->name ?? 'N/A' }}
                                        </td>
                                        <td class="name">
                                            {{ $detail->unitData->name ?? 'N/A' }}
                                        </td>
                                        <td class="name">{{ $detail->quantity }}</td>
                                        <td class="name">{{ number_format($detail->mrp, $currencyDecimals ) }}</td>
                                        <td class="name">{{ number_format($detail->amount, $currencyDecimals ) }}</td>
                                        <td class="name">{{ $detail->product_description }}</td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="7" class="text-center">Sorry, No Records found!</td>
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
        $('#value-table').DataTable({
            "columnDefs": [{
                "searchable": false,
                "orderable": false,
                "targets": 0 // target the first column for serial numbers
            }],
            "order": [[1, 'asc']], // order by the second column (Product name)
        });
    });
</script>
@endsection