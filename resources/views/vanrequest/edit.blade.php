

@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Van stock request</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <strong>Validation Error!</strong>
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <strong>Error!</strong> {{ session('error') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              <strong>Success!</strong> {{ session('success') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif
@php
    $statusBadges = [
        0 => '<label class="badge badge-danger">Canceled</label>',
        1 => '<label class="badge badge-warning">Pending</label>',
        2 => '<label class="badge badge-info">Approved</label>',
    ];
    $statusBadge = $statusBadges[$vanrequst->status] ?? '<label class="badge badge-success">Confirm</label>';
@endphp

<div style="display:flex; flex-wrap:wrap; gap:16px; margin-bottom:20px;">
    <div class="card card-body py-2" style="flex:1; min-width:180px;">
        <small class="text-muted d-block">Request No</small>
        <h5 class="mb-0">{{ $vanrequst->invoice_no }}</h5>
    </div>
    <div class="card card-body py-2" style="flex:1; min-width:180px;">
        <small class="text-muted d-block">Date</small>
        <h5 class="mb-0">{{ sys_date($vanrequst->in_date) }}</h5>
    </div>
    <div class="card card-body py-2" style="flex:1; min-width:180px;">
        <small class="text-muted d-block">Van</small>
        <h5 class="mb-0">@foreach($vanrequst->van as $van_detail){{ $van_detail->name }}@endforeach</h5>
    </div>
    <div class="card card-body py-2" style="flex:1; min-width:180px;">
        <small class="text-muted d-block">Requested By</small>
        <h5 class="mb-0">@foreach($vanrequst->user as $user){{ $user->name }}@endforeach</h5>
    </div>
    <div class="card card-body py-2" style="flex:1; min-width:180px;">
        <small class="text-muted d-block">Status</small>
        <h5 class="mb-0">{!! $statusBadge !!}</h5>
    </div>
</div>
{{-- (2026-11-18) cancel a pending request (nothing has moved yet) --}}
@if((int) $vanrequst->status === 1)
<form method="POST" action="{{ route('vanrequest.cancel', $vanrequst->id) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:8px 0 12px;padding:10px 12px;border:1px solid #fecaca;background:#fef2f2;border-radius:10px"
      onsubmit="return confirm('Cancel van request {{ $vanrequst->invoice_no }}?')">
  @csrf
  <span style="font-size:.84rem;color:#991b1b;font-weight:700">Cancel this request instead of approving it</span>
  <input type="text" name="cancel_reason" class="form-control" required maxlength="255" placeholder="Reason" style="flex:1;min-width:200px;height:32px">
  <button type="submit" class="btn btn-sm btn-outline-danger">Cancel request</button>
</form>
@endif
<form class="form-sample"  action="{{ route('vanrequest.update') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                 <input type="hidden" name="vanrequst_id" value="{{$vanrequst->id}}">
                  {{-- (2026-11-18) inventory in the ERP: the approved quantities leave this warehouse --}}
                  @if(!empty($whOn))
                  <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;margin:6px 0 12px;padding:12px 14px;background:#f5f6ff;border:1px solid #e0e7ff;border-radius:10px">
                    <div style="min-width:260px">
                      <label class="required" style="display:block;font-size:.72rem;font-weight:800;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;margin-bottom:5px">Load from warehouse</label>
                      <select name="warehouse_id" class="form-control" required>
                        @foreach($whNormal as $w)<option value="{{ $w->id }}" {{ (int) $w->id === (int) $whDefault ? 'selected' : '' }}>{{ $w->name }}{{ $w->is_default === 'Yes' ? ' (default)' : '' }}</option>@endforeach
                      </select>
                    </div>
                    <div style="font-size:.8rem;color:#4b5563;max-width:520px">The goods leave this warehouse when the salesman confirms the load in the app (at the same time they go into the van). Approving checks that the warehouse has enough.</div>
                  </div>
                  @endif
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" width="100%">
                      <thead>
                        <tr>
                          <th width="5%">NO</th>
                          <th width="55%">Product</th>
                          <th width="15%">Unit</th>
                          <th width="10%">Qty</th>
                          <th width="15%" class="required">Approved Qty</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if($vanrequst)
                        @foreach($vanrequst->detail as $key=>$van)
                        <tr id="{{$van->id}}">
                        <td>{{1+$key}}</td>
                        <input type="hidden" class="form-control"  name="van_stock_detail_id[]" value="{{$van->id}}" />
                            <td class="name">{{$van->product_name}} </td>
                            <td class="name"> {{ $van->unitMaster->name ?? '' }} </td>
                            <td class="name"> {{$van->quantity}} </td>
                            <td class="name">  <input type="text" class="form-control approved-qty"  name="approved_qty[]" value="{{$van->quantity}}" data-id="{{ $van->id }}" min="0" width="50%" /></td>
                      </tr>
                      @if($van->serial_barcode_required=='YES')
                      <tr class="serial-row" id="serial-row-{{ $van->id }}">
                        <td colspan="5">
                            <div id="serial-container-{{ $van->id }}">
                            @for ($i = 0; $i < $van->quantity; $i++)
                        <input type="text" class="form-control mb-1" 
                               name="serial_number[{{ $van->id }}][]" 
                               placeholder="Enter Serial Number {{ $i + 1 }}" onblur="checkSerialAvailability(this)">
                    @endfor

                            </div>
                        </td>
                    </tr>
                    @endif
                        @endforeach
                        @else
                        <tr><td colspan="2">Sorry, No Records found!</td></tr>
                        @endif
                      </tbody>
                    </table>
                  </div>
                  <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Submit<i class="fas fa-save"></i>


</button>
                    </div>
                    
                    
                    
                  </form>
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
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Listen for changes in approved_qty inputs
        document.querySelectorAll('.approved-qty').forEach(function(input) {
            input.addEventListener('input', function() {
                const qty = parseInt(this.value) || 0; // Get the quantity entered
                const id = this.getAttribute('data-id'); // Get the related van ID
                const serialContainer = document.getElementById(`serial-container-${id}`);
                
                // Clear previous serial inputs
                serialContainer.innerHTML = '';

                // Add serial number input fields based on approved_qty
                for (let i = 0; i < qty; i++) {
                    const serialInput = document.createElement('input');
                    serialInput.type = 'text';
                    serialInput.name = `serial_number[${id}][]`; // Name format for serial numbers
                    serialInput.classList.add('form-control', 'mb-1');
                    serialInput.placeholder = `Enter Serial Number ${i + 1}`;
                    serialContainer.appendChild(serialInput);
                }
            });
        });
    });
</script>
<script>
function checkSerialAvailability(input) {
    const serialNumber = input.value; // Get the entered serial number
    const vanId = input.name.match(/\d+/)[0]; // Get the van ID from the name attribute

    // Generate the full URL using the Blade 'url' helper
    const url = `{{ url('check-serial-availability') }}/${serialNumber}`;

    // Send an AJAX request to check the serial number status
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'not_available') {
                alert(`Serial number ${serialNumber} is not available.`);
                input.value = ''; // Clear the input field if serial number is not available
            }
        })
        .catch(error => console.error('Error:', error));
}
</script>
@endsection


     

