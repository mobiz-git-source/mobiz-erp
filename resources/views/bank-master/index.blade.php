@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Banks</h1><p>Bank accounts, their GLs and charge clearing accounts</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('bank-master.create') }}"><i class="mdi mdi-plus"></i> New bank</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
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
                    @if ($message = Session::get('success'))
                        <div class="alert alert-success">
                            {{ $message }}
                        </div>
                    @endif

                    <div class="table-responsive" >
                        <table class="table table-bordered table-striped table-sm" style="font-size: 12px;" id="value-table">
                            <thead style="background-color: #d6d6d6; color: #000;">
                                <tr>
                                    <th class="text-left">No</th>
                                    <th class="text-left">Code</th>
                                    <th class="text-left">Bank Name</th>
                                    <th class="text-left">IBAN No</th>
                                    <th class="text-left">Branch</th>
                                    <th class="text-left">Swift Code</th>
                                    <th class="text-left">Account No</th>
                                    <th class="text-left">Account Type</th>
                                    <th class="text-left">GL Code</th>
                                    <th class="text-left">GL Name</th>
                                    <th>Bank Charges Clearing</th>
                                    <th class="text-left">Default</th>
                                    <th class="text-left">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($bankMasters as $index => $bank)
                                    <tr>
                                        <td class="text-left">{{ $index + 1 }}</td>
                                        <td class="text-left">{{ $bank->code }}</td>
                                        <td class="text-left">{{ $bank->bank_name }}</td>
                                        <td class="text-left">{{ $bank->account_name }}</td>
                                         <td class="text-left">{{ $bank->branch }}</td>
                                          <td class="text-left">{{ $bank->swift_code }}</td>
                                        <td class="text-left">{{ $bank->account_no }}</td>
                                        <td class="text-left">{{ $bank->type }}</td>
                                        <td class="text-left">
                                            @if($bank->account != null)
                                                {{ $bank->account->Code }}
                                            @endif
                                        </td>
                                        <td class="text-left">
                                            @if($bank->account != null)
                                                {{ $bank->account->name ?? '' }}
                                            @endif
                                        </td>
                                          <td class="text-left">
                                            @if($bank->account != null)
                                                {{ $bank->bankcharge->name ?? '' }}
                                            @endif
                                        </td>
                                        <td class="text-left">{{ $bank->is_default }}</td>
                                        <td class="text-left">
                                            <a class="btn btn-warning btn-sm" href="{{ route('bank-master.edit', $bank->id) }}">
                                                Edit
                                            </a>
                                              <form action="{{ route('bank-master.destroy', $bank->id) }}" 
          method="POST" 
          style="display: inline-block;"
          onsubmit="return confirm('Are you sure you want to delete this record?')">
        @csrf
        @method('DELETE')
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
    </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center">No records found</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<style>
    .table-responsive {
        overflow-x: auto;
    }
    .table th, .table td {
        padding: 5px;
        text-align: left; /* Changed from center to left */
        vertical-align: middle;
    }
    .btn-sm {
        padding: 3px 6px;
        font-size: 10px;
    }
    .newicon i {
        font-size: 30px;
    }
    /* Ensure text-left class works */
    .text-left {
        text-align: left !important;
    }
</style>
@endsection
@section('script')
<script>
  $(document).ready(function () {
    $('#value-table').DataTable({
        paging: true,        // Disable pagination
        info: true,          // Hide "Showing x of y entries"
        lengthChange: true,  // Hide page length dropdown
        ordering: true,       // Keep sorting
        searching: true,      // Show search box
        responsive: true
    });
});
</script>
@endsection