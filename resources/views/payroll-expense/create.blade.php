@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="content-wrapper">
<div class="mz mz-skin">
  <div class="mz-hero"><div><h1>Add Employee Expense</h1></div><div class="mz-right"></div></div>
  <div class="skin-wrap">
    <div class="card">
        {{-- Success Message --}}
@if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

{{-- Validation Errors --}}
@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
        <div class="card-body">
            <h4>Add Employee Expense</h4>
            <form method="POST" action="{{ route('payroll-expense.store') }}">
                @csrf
                                            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <div class="row">
                    <div class="col-md-4">
                <div class="form-group row">
                    <label>Date</label>
                   <input type="date" name="in_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                </div>
                 <div class="col-md-4">
                <div class="form-group">
                    <label>Employee</label>
                    <select name="customer_id" class="form-control select2" required>
                        <option value="">-- Select Employee --</option>
                        @foreach($customers as $cust)
                        <option value="{{ $cust->id }}">{{ $cust->name }}</option>
                        @endforeach
                    </select>
                </div>
                </div>
                 <div class="col-md-4">
                <div class="form-group">
                    <label>Type</label>
                    <select name="account_head_id" class="form-control select2" required>
                        <option value="">-- Select Type --</option>
                        @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
                </div>
                </div>
               
                       <div class="row">
                        <div class="col-md-4">
                <div class="form-group">
                    <label>Amount</label>
                     <input type="number" step="0.01" name="amount" id="amount" class="form-control" required>
                </div>
                </div>
                <div class="col-md-4">
                <div class="form-group">
                    <label>VAT</label>
 <input type="number" step="0.01" name="vat" id="vat" class="form-control" required>
                </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Total Amount</label>
                    <input type="number" step="0.01" name="total_amount" id="total_amount" class="form-control" readonly required>
                </div>
                </div>
                </div>
                 <div class="form-group">
                    <label>Narration</label>
                    <textarea name="narration" class="form-control"></textarea>
                </div>
                <button class="btn btn-success">Submit</button>
            </form>
        </div>
    </div>
</div>
</div>
</div>
@endsection
@section('script')
<script>
    $(document).ready(function () {
        function calculateTotal() {
            const amount = parseFloat($('#amount').val()) || 0;
            const vat = parseFloat($('#vat').val()) || 0;
            $('#total_amount').val((amount + vat).toFixed(2));
        }

        $('#amount, #vat').on('input', calculateTotal);
         $('.select2').select2({
        placeholder: function() {
            return $(this).data('placeholder') || 'Select ';
        },
        allowClear: true,
        width: '100%'
    });
    }); 
</script>
@endsection
