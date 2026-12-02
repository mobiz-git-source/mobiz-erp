@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Invoice Confirmation & Merge</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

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
                                        <th>Delivery Note</th>
                                     
                                        <th>Name</th>
                                        <th>Pick List</th>
                                        <!-- <th>User</th> -->

                                    </tr>
                                </thead>
                                <tbody>
                                    @if(count($results))
                                        @foreach($results as $key => $res)
                                      
                                            <tr id="">
                                                <td class="name">
                                                    <input type="checkbox" class="orderCheckbox"  name="orders[]"
                                                    value="{{ $res->goods_out_order_id }}|{{ $res->delivery_note_id }}|{{ $res->pick_list_id }}"  />
                                                    {{ $res->goods_out_invoice }}
                                                </td>
                                                <td class="name">{{ $res->delivery_note_invoice}}</td>
                                              
                                                <td class="name">
                                                 
                                                        {{ $res->customer_name }}
                                                  
                                                </td>
                                                <td class="name">
                                                {{ $res->pick_list_invoice }}
                                                </td>
                                                <!-- <td class="name">
                                                  
                                                </td> -->
                                               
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
