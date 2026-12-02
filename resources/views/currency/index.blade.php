@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Currencies</h1><p>Currencies, decimals, denominations and exchange rates</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('currency.create') }}"><i class="mdi mdi-plus"></i> New currency</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          @if(session('success'))
            <div class="alert alert-success">
              <p>{{ session('success') }}</p>
            </div>
          @endif

          <div class="table-responsive">
            <table class="table table-hover" id="currency-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Code</th>
                  <th>Country Name</th>
                  <th>Currency Name</th>
                  <th>Is Default</th>
                  <th>Denominations</th>
                  <th>No of Decimals</th>
                  <th>Minor Unit</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @if(count($currencies))
                  @foreach($currencies as $key => $currency)
                    <tr id="{{ $currency->id }}">
                      <td>{{ $key+1 }}</td>
                      <td>{{ $currency->code }}</td>
                      <td>{{ $currency->country_name }}</td>
                      <td>{{ $currency->currency }}</td>
                      <td>{{ $currency->is_default ? 'Yes' : 'No' }}</td>
                      <td>
                        @foreach($currency->denominations as $denom)
                          {{ $denom->denomination }}@if(!$loop->last), @endif
                        @endforeach
                      </td>
                      <td>{{ $currency->no_of_decimals }}</td>
                      <td>{{ $currency->minor_unit }}</td>
                      <td>
                          <a href="{{ route('currency.show', $currency->id) }}" 
     class="btn btn-info btn-sm" 
     title="View Currency Details">
     <i class="mdi mdi-eye"></i> View
  </a>
                        <a href="{{ route('currency.edit', $currency->id) }}" class="btn btn-primary">
                          <i class="fa fa-edit"></i>
                        </a>
                        <form action="{{ route('currency.destroy', $currency->id) }}" method="POST" style="display:inline-block;">
                          @csrf
                          @method('DELETE')
                                                <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                          <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure to delete this currency?')">
                            <i class="fa fa-trash"></i>
                          </button>
                        </form>
                      </td>
                    </tr>
                  @endforeach
                @else
                  <tr><td colspan="7">Sorry, No Records found!</td></tr>
                @endif
              </tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

@endsection

@section('script')
<script>
  $(document).ready( function () {
    $('#currency-table').DataTable();
  });
</script>
@endsection
