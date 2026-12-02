@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Delivery Note Cancel</h1></div><div class="mz-right"></div></div>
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
                                        <th>Delivery Note  No</th>
                                        <th>Date</th>
                                        <th>Name</th>
                                        <th>So Reference</th>
                                        <th>Van</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(count($results))
                                    @foreach($results as $key=>$res)
                                    <tr id="{{$res->id}}">
                                        <td class="name">
                                            {{$res->DeliveryNoteNo}}
                                        </td>
                                        <td class="name">{{$res->in_date}}</td>
                                       
                                        <td class="name">
                                            @foreach($res->customer as $cust)
                                            {{$cust->name}}
                                            @endforeach
                                        </td>
                                        <td class="name"> {{$res->invoice_no}}</td>
                                        <td class="name">
                                            @foreach($res->van as $van)
                                            {{$van->name}}
                                            @endforeach
                                        </td>
                                        <td>
                                            <a class="btn btn-minier btn-warning btn-edit" href="delivery-note/{{$res->deliveryNoteId}}/cancel">
                                               Cancel
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                    @else
                                    <tr>
                                        <td colspan="7">Sorry, No Records found!</td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                 

                </div> <!-- End of card-body -->
            </div> <!-- End of card -->
        </div> <!-- End of col-lg-12 -->
    </div> <!-- End of content-wrapper -->
</div> <!-- End of main-panel -->
@endsection
@section('script')
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
$('value-table').DataTable({
order:[[0,'desc']
});
} );
</script>
@endsection
