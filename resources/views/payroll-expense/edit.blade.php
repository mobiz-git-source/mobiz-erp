@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="content-wrapper">
<div class="mz mz-skin">
  <div class="mz-hero"><div><h1>Edit Employee Expense</h1></div><div class="mz-right"></div></div>
  <div class="skin-wrap">
    <div class="card">
        {{-- Success Message --}}
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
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
            <h4>
                Edit Employee Expense
                <span class="badge bg-warning text-dark ms-2">Draft</span>
                <a href="{{ route('payroll-expense.index') }}" class="btn btn-secondary btn-sm float-right">Back</a>
            </h4>

            <form method="POST" action="{{ route('payroll-expense.update', $record->id) }}">
                @csrf
                @method('PUT')
                            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group row">
                            <label>Date</label>
                            <input type="date" name="in_date" class="form-control"
                                value="{{ old('in_date', $record->in_date) }}" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Employee</label>
                            <select name="customer_id" class="form-control select2" required>
                                <option value="">-- Select Employee --</option>
                                @foreach($customers as $cust)
                                    <option value="{{ $cust->id }}"
                                        {{ old('customer_id', $record->customer_id) == $cust->id ? 'selected' : '' }}>
                                        {{ $cust->name }}
                                    </option>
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
                                    <option value="{{ $acc->id }}"
                                        {{ old('account_head_id', $record->account_head_id) == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Amount</label>
                            <input type="number" step="0.01" name="amount" id="amount" class="form-control"
                                value="{{ old('amount', $record->amount) }}" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>VAT</label>
                            <input type="number" step="0.01" name="vat" id="vat" class="form-control"
                                value="{{ old('vat', $record->vat) }}" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Total Amount</label>
                            <input type="number" step="0.01" name="total_amount" id="total_amount"
                                class="form-control" readonly
                                value="{{ old('amount', $record->amount) + old('vat', $record->vat) }}">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Narration</label>
                    <textarea name="narration" class="form-control">{{ old('narration', $record->narration) }}</textarea>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-success">Update</button>
                    <a href="{{ route('payroll-expense.index') }}" class="btn btn-secondary">Cancel</a>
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
    $(document).ready(function () {
        function calculateTotal() {
            const amount = parseFloat($('#amount').val()) || 0;
            const vat    = parseFloat($('#vat').val()) || 0;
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
