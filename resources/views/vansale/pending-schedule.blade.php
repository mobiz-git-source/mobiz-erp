@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Create Schedule</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    

                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{$message}}</p>
                    </div>
                    @endif

                    <form class="form-sample" action="{{url('sale-to-schedule.store')}}" method="post">
                        {{csrf_field()}}
                        <div class="row mz-filters">
                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <label>Driver</label>
<select class="form-control" name="driver_id" id="driver_id">
                                    <option value="0">Select Driver</option>
                                    @foreach($driver as $use)
                                    <option value="{{$use->id}}">{{$use->name}}</option>
                                    @endforeach
                                    @foreach($user as $use)
                                    <option value="{{$use->id}}">{{$use->name}}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <label>Schedule Date</label>
<input type="date" name="schedule_date" class="form-control">
                            </div>

                            <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                                <div class="submitbutton">
                                    <button type="submit" class="btn btn-primary mb-2 submit">Create Schedule</button>
                                </div>
                            </div>
                        </div>

                        <p class="card-description"></p>

                        <div class="table-responsive">
                            <table class="table table-hover" id="value-table">
                                <thead>
                                    <tr>
                                        <th>Delivery Note  No</th>
                                        <th>Date</th>
                                        <th>Customer Code</th>
                                        <th>Name</th>
                                        <th>So Reference</th>
                                        <th>Van</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(count($results))
                                    @foreach($results as $key=>$res)
                                    <tr id="{{$res->id}}">
                                        <td class="name">
                                            <input type="checkbox" class="orderCheckbox" name="sales_id[{{ $res->deliveryNoteId }}]" />
                                            
                                            {{$res->DeliveryNoteNo}}
                                        </td>
                                        <td class="name" data-order="{{ $res->in_date }}">{{ sys_date($res->in_date) }}</td>
                                        <td class="name">
                                            @foreach($res->customer as $cust)
                                            {{$cust->code}}
                                            @endforeach
                                        </td>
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
                                            <!-- <a class="btn btn-minier btn-warning btn-edit" href="vanrsale/{{$res->id}}/view">
                                                <i class="fa fa-edit"></i>
                                            </a> -->
                                        </td>
                                    </tr>
                                    @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </form>

                </div> <!-- End of card-body -->
            </div> <!-- End of card -->
        </div> <!-- End of col-lg-12 -->
    </div> <!-- End of content-wrapper -->
</div> <!-- End of main-panel -->
@endsection
@section('script')
<script>
    $(document).ready(function () {
        $('#value-table').DataTable({
            order: [[1, 'desc']],
            columnDefs: [{ targets: [0, 6], orderable: false }],
            language: { emptyTable: 'No delivery notes are waiting for a schedule.' }
        });
    });
</script>
@endsection
