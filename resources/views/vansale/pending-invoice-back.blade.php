@extends('layouts.layout')
@section('content')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            <h4 class="card-title">Invoice Confirmation & Merge</h4>
                        </div>
                    </div>

                    <form class="form-sample" action="{{ url('confirmation-invoice') }}" method="get">
                        {{ csrf_field() }}
                        <div class="row">
                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <select class="form-control" name="user_id" id="user_id">
                                    <option value="0">Select User</option>
                                    @foreach($user as $use)
                                        <option value="{{ $use->id }}">{{ $use->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <select class="form-control" name="customer_id" id="customer_id">
                                  
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                                <div class="submitbutton">
                                    <button type="submit" class="btn btn-primary mb-2 submit">Get</button>
                                </div>
                            </div>
                        </div>
                    </form>

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    <p class="card-description"></p>
                    <div class="table-responsive">
                  
                        <form class="form-sample" action="{{ url('sale-to-confirm') }}" method="get">
                            {{ csrf_field() }}
                            <button type="submit" class="btn btn-primary mb-2 submit">Confirm Invoice</button>
                            <table class="table table-hover" id="value-table">
                                <thead>
                                    <tr>
                                        <th>Sales Order No</th>
                                        <th>Date</th>
                                        <th>Customer code</th>
                                        <th>Name</th>
                                        <th>Pick List</th>
                                        <th>User</th>

                                    </tr>
                                </thead>
                                <tbody>
                                    @if(count($results))
                                        @foreach($results as $key => $res)
                                      
                                            <tr id="">
                                                <td class="name">
                                                    <input type="checkbox" class="orderCheckbox" name="order_id[{{ $res->id }}]" />
                                                    {{ $res->invoice_no }}
                                                </td>
                                                <td class="name">{{ $res->in_date }}</td>
                                                <td class="name">
                                                    @foreach($res->customer as $cust)
                                                        {{ $cust->code }}
                                                    @endforeach
                                                </td>
                                                <td class="name">
                                                    @foreach($res->customer as $cust)
                                                        {{ $cust->name }}
                                                    @endforeach
                                                </td>
                                                <td class="name">
                                                @if($res->details->isNotEmpty())
    {{ $res->details->first()->picklistNo }}     <input type="hidden" name="picklist[{{ $res->id }}][]" value="{{ $res->details->first()->picklistID }}"/>
@endif
                                                </td>
                                                <td class="name">
                                                    @foreach($res->user as $use)
                                                        {{ $use->name }}
                                                    @endforeach
                                                </td>
                                               
                                            </tr>
                                          
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="6">Sorry, No Records found!</td>
                                        </tr>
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
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    $(document).ready(function() {
        $('#value-table').DataTable({
            order: [[0, 'desc']]
        });
    });
</script>
<script>
    $(document).ready(function() {
        $('#user_id').change(function() {
            var userId = $(this).val();

            $.ajax({
                url: "{{ str_replace('/__ID__', '', route('get.customers.by.user', '__ID__')) }}/" + userId,
                method: 'GET',
                success: function(data) {
                    $('#customer_id').empty();
                    $('#customer_id').append('<option value="">Select Customer</option>');
                    
                    $.each(data, function(key, customer) {
                        $('#customer_id').append('<option value="' + customer.id + '">' + customer.name + '</option>');
                    });
                },
                error: function(xhr, status, error) {
                    console.error(xhr.responseText);
                }
            });
        });
    });
  
</script>
@endsection
