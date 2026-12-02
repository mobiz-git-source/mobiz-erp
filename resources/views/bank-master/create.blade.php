@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
/* Ensure form fields are properly spaced and fit within 1024x768 */
.createtable .form-group {
    margin-bottom: 10px;
}

.createtable .form-control {
    height: 36px; /* Optimize for easier entry */
    font-size: 14px;
}

/* Adjust label widths */
.createtable .form-group label {
    font-size: 14px;
    text-align: right;
    padding-right: 5px;
}

/* Ensure table compatibility */
#componentTable {
    width: 100%;
    overflow-x: auto;
}

@media (max-width: 1024px) {
    .createtable .form-group label {
        font-size: 13px;
    }

    .createtable .form-control {
        font-size: 13px;
    }
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New bank</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('bank-master-index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form class="form-sample" action="{{ url('bank-master-store') }}" method="post">
                        {{ csrf_field() }}
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <div class="row">
                            <!-- Code Field -->
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">Code:</label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control" placeholder="Enter code" name="code" required />
                                    </div>
                                </div>
                            </div>

                            <!-- Bank Name -->
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">Bank Name:</label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control" placeholder="Enter bank name" name="bank_name" required />
                                    </div>
                                </div>
                            </div>

                            <!-- Account Name -->
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">IBAN No:</label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control" placeholder="Enter IBAN No" name="account_name" />
                                    </div>
                                </div>
                            </div>

                            <!-- Currency -->
                            {{-- Branch --}}
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Branch</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="branch" class="form-control">
                                    </div>
                                </div>
                            </div>

                            {{-- Swift Code --}}
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Swift Code</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="swift_code" class="form-control">
                                    </div>
                                </div>
                            </div>

                            <!-- Account No -->
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">Account No:</label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control" placeholder="Enter account number" name="account_no" />
                                    </div>
                                </div>
                            </div>

                            <!-- GL -->
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">GL:</label>
                                    <div class="col-sm-9">
                                   
                                    <select class="form-control select2" name="gl">
                                        <option value="" >Select Gl</option>
                                    @foreach($accountHead as $head)
                                            <option value="{{$head->id}}" >{{$head->name}}</option>
                                    @endforeach
                                        </select>
                                    
                                    </div>
                                </div>
                            </div>
                             <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">Bank Charges Clearing:</label>
                                    <div class="col-sm-9">
                                   
  
                                    <select class="form-control select2 " name="bank_charges_clearing_gl" required>
                                        <option value="" >Select Gl</option>
                                    @foreach($bankcharges as $head)
                                            <option value="{{$head->id}}" >{{$head->name}}</option>
                                    @endforeach
                                        </select>
                                    
                                    </div>
                                </div>
                            </div>

                            <!-- Account Type -->
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">Account Type:</label>
                                    <div class="col-sm-9">
                                    <select class="form-control" name="type">
                                            <option value="BANK" >BANK</option>
                                            <option value="CASH">CASH</option>
                                            <option value="CARD">CARD</option>
                                            <option value="EXCHANGE">EXCHANGE</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">Is Default:</label>
                                    <div class="col-sm-9">
                                    <select class="form-control" name="is_default">
                                            <option value="Yes" >Yes</option>
                                            <option value="No">No</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="text-center mt-3">
                            <button type="submit" class="btn btn-primary">Submit <i class="fas fa-save"></i></button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>


@endsection 

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
     $(document).ready(function () {
    // Initialize Select2 for existing product dropdowns
    $('.select2').select2({
        placeholder: '-- Select  --',
        allowClear: true
    }); 
     }); 
      
</script>
@endsection