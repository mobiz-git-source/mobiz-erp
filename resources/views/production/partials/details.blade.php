@if($production)
<div class="production-details">
    <div class="row">
        <div class="col-md-6">
            <h6>Basic Information</h6>
            <table class="table table-sm table-bordered">
                <tr>
                    <th>Production No:</th>
                    <td>{{ $production->invoice_no }}</td>
                </tr>
                <tr>
                    <th>Date:</th>
                    <td>{{ $production->in_date }}</td>
                </tr>
                <tr>
                    <th>Quantity:</th>
                    <td>{{ $production->quantity }}</td>
                </tr>
                <tr>
                    <th>Status:</th>
                    <td>
                        @if($production->status==0) 
                            <label class="badge badge-danger">Cancelled</label> 
                        @elseif($production->status==1) 
                            <label class="badge badge-info">Pending</label> 
                        @elseif($production->status==2) 
                            <label class="badge badge-success">Confirm</label> 
                        @endif
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="col-md-6">
            <h6>Related Information</h6>
            <table class="table table-sm table-bordered">
                <tr>
                    <th>Product:</th>
                    <td>
                        @foreach($production->products as $product)
                            {{ $product->name }}<br>
                        @endforeach
                    </td>
                </tr>
                <tr>
                    <th>Production Order:</th>
                    <td>
                        @foreach($production->productionOrder as $order)
                            {{ $order->invoice_no }}<br>
                        @endforeach
                    </td>
                </tr>
                <tr>
                    <th>Shift:</th>
                    <td>
                        @foreach($production->shift as $shift)
                            {{ $shift->name }}<br>
                        @endforeach
                    </td>
                </tr>
                <tr>
                    <th>Location:</th>
                    <td>
                        @foreach($production->warehouse as $warehouse)
                            {{ $warehouse->name }}<br>
                        @endforeach
                    </td>
                </tr>
            </table>
        </div>
    </div>
    
    <!-- Add more details as needed -->
    @if($production->detail && $production->detail->count() > 0)
    <div class="row mt-3">
        <div class="col-md-12">
            <h6>Production Details</h6>
            <table class="table table-sm table-bordered">
                <thead>
                    <tr>
                        <th>Detail Field 1</th>
                        <th>Detail Field 2</th>
                        <!-- Add more detail fields as needed -->
                    </tr>
                </thead>
                <tbody>
                    @foreach($production->detail as $detail)
                    <tr>
                        <td>{{ $detail->field1 }}</td>
                        <td>{{ $detail->field2 }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@else
<div class="alert alert-warning">No details found.</div>
@endif