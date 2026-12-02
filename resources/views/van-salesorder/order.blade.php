@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit SO</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('sales-order.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{$message}}</p>
                    </div>
                    @endif
                   
                    <div class="table-responsive">
                        <form class="form-sample" action="{{url('sale-to-picklist.store')}}" method="post">
                            {{csrf_field()}}
                            <table class="table table-hover" id="value-table">
                                <thead>
                                    <tr>
                                        <th>SO No</th>
                                        <th>Date</th>
                                        <th>Name</th>
                                        <th class="text-right">Total</th>
                                        <th class="text-right">Discount</th>
                                        <th class="text-right">Vat</th>
                                        <th class="text-right">Round off</th>
                                        <th class="text-right">Grand Total</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(count($results))
                                        @foreach($results as $key=>$res)
                                        <tr>
                                            <td>{{$res->SoNo}}</td>
                                            <td>{{sys_date($res->Soin_date)}}</td>
                                            <td>{{$res->customer_name}}</td>
                                            <td class="text-right">{{number_format($res->SOtotal,$currencyDecimals ?? 2)}}</td>
                                            <td class="text-right">{{number_format($res->SOdiscount,$currencyDecimals ?? 2)}}</td>
                                            <td class="text-right">{{number_format($res->SOtotal_tax,$currencyDecimals ?? 2)}}</td>
                                            <td class="text-right">{{number_format($res->SOround_off,$currencyDecimals ?? 2)}}</td>
                                            <td class="text-right">{{number_format($res->SOgrand_total,$currencyDecimals ?? 2)}}</td>
                                            <td>
                                                <a class="btn btn-minier btn-warning btn-edit" href="sales-order/{{$res->SOID}}/edit">Edit</a>
                                            </td>
                                        </tr>
                                        @endforeach
                                    @else
                                        <tr><td colspan="9" class="text-center">Sorry, No Records found!</td></tr>
                                    @endif
                                </tbody>
                            </table>
                        </form>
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
            order: [], // Remove this line or set to empty array for no initial sorting
            // OR keep your current order if you want DataTable to sort by SO No
            // order: [[0, 'desc']]
        });
    });
</script>

<style>
    .text-right {
        text-align: right;
    } 
</style>
@endsection