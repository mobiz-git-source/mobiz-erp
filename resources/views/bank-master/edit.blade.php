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
      <div class="mz-hero"><div><h1>Edit bank</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('/bank-master-index')])</div></div>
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

                    <form action="{{ route('bank-master.update', $bankMaster->id) }}" method="POST">
                        @csrf
                        @method('POST')
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">Code:</label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control" name="code" value="{{ $bankMaster->code }}" required />
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">Bank Name</label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control" name="bank_name" value="{{ $bankMaster->bank_name }}" required />
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">IBAN No:</label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control" name="account_name" value="{{ $bankMaster->account_name }}" />
                                    </div>
                                </div>
                            </div>
                            <!-- <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">Currency</label>
                                    <div class="col-sm-9">
                                        <select class="form-control" name="currency">
                                            <option value="USD" {{ $bankMaster->currency == 'USD' ? 'selected' : '' }}>USD</option>
                                            <option value="Shilling" {{ $bankMaster->currency == 'Shilling' ? 'selected' : '' }}>Shilling</option>
                                        </select>
                                    </div>
                                </div>
                            </div> -->
                            <div class="col-md-6">
    <div class="form-group row">
        <label class="col-sm-3 col-form-label">Branch:</label>
        <div class="col-sm-9">
            <input type="text" class="form-control"
                   name="branch"
                   value="{{ $bankMaster->branch }}" />
        </div>
    </div>
</div>

{{-- Swift Code --}}
<div class="col-md-6">
    <div class="form-group row">
        <label class="col-sm-3 col-form-label">Swift Code:</label>
        <div class="col-sm-9">
            <input type="text" class="form-control"
                   name="swift_code"
                   value="{{ $bankMaster->swift_code }}" />
        </div>
    </div>
</div>
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">Account No:</label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control" name="account_no" value="{{ $bankMaster->account_no }}" />
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">GL</label>
                                    <div class="col-sm-9">
                                    <select class="form-control select2" name="gl">
                                    @foreach($accountHead as $head)
                                    @if($bankMaster->gl==$head->id)
                                            <option selected value="{{$head->id}}" >{{$head->name}}</option>
                                            @else
                                            <option value="{{$head->id}}" >{{$head->name}}</option>
                                            @endif
                                    @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                           <div class="col-md-6">
    <div class="form-group row">
        <label class="col-sm-3 col-form-label required">Bank Charges Clearing</label>
        <div class="col-sm-9">
            <select class="form-control select2" name="bank_charges_clearing_gl">
                
                {{-- Default Select Option --}}
                <!-- <option value="" {{ empty($bankMaster->bank_charges_clearing_gl) ? 'selected' : '' }}>
                    Select
                </option> -->

                @foreach($bankcharges as $head)
                    <option value="{{ $head->id }}"
                        {{ $bankMaster->bank_charges_clearing_gl == $head->id ? 'selected' : '' }}>
                        {{ $head->name }}
                    </option>
                @endforeach

            </select>
        </div>
    </div>
</div>
                           <div class="col-md-6">
    <div class="form-group row">
        <label class="col-sm-3 col-form-label required">Account Type</label>
        <div class="col-sm-9">
            <select class="form-control" name="type" id="type">
                @php
                    $types = ['BANK' => 'BANK', 'CASH' => 'CASH', 'CARD' => 'CARD', 'EXCHANGE' => 'EXCHANGE'];
                    $currentType = $bankMaster->type ?? 'BANK';
                @endphp
                
                @foreach($types as $value => $label)
                    <option value="{{ $value }}" {{ $currentType == $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('type')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label required">Is Default:</label>
                                    <div class="col-sm-9">
                                    <select class="form-control" name="is_default">
                                    @if($bankMaster->is_default=='Yes')
                                            <option selected value="Yes" >Yes</option>
                                            <option value="No">No</option>
                                            @else
                                            <option  value="Yes" >Yes</option>
                                            <option selected value="No">No</option>
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="submitbutton">
                            <button type="submit" class="btn btn-primary">Update <i class="fas fa-save"></i></button>
                            <a href="{{ route('bank-master.index') }}" class="btn btn-secondary">Cancel</a>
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
       
        allowClear: true
    }); 
     }); 
</script>
@endsection