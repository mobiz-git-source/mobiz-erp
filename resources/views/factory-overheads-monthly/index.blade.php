@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Monthly factory overheads</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('overheads.monthly.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

          {{-- Header --}}
          

          {{-- Success Message --}}
          @if ($message = Session::get('success'))
            <div class="alert alert-success">
              <p>{{ $message }}</p>
            </div>
          @endif

          {{-- Table --}}
          <div class="table-responsive">
            <table class="table table-hover" id="overheads-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Year</th>
                  <th>Month</th>
                  <th>Total Amount</th>
                  <th>Actions</th>
                </tr>
              </thead>

              <tbody>
                @forelse($records as $key => $r)
                  <tr>
                    <td>{{ $key + 1 }}</td>
                    <td>{{ $r->year }}</td>
                   <td>{{ \Carbon\Carbon::create()->month($r->month)->format('F') }}</td>

                    <td>{{ number_format($r->total,$currencyDecimals ?? 2) }}</td>
                      <td class="action-buttons">
                                            <a href="{{ route('overheads.monthly.edit', ['year' => $r->year, 'month' => $r->month]) }}" 
                                               class="btn btn-sm btn-info"
                                               title="Edit">
                                                <i class="mdi mdi-pencil"></i>
                                            </a>
                                            
                                            <form action="{{ route('overheads.monthly.destroy', ['year' => $r->year, 'month' => $r->month]) }}" 
                                                  method="POST" 
                                                  style="display: inline-block;"
                                                  onsubmit="return confirm('Are you sure you want to delete this month?')">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                                                <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                    <i class="mdi mdi-delete"></i>
                                                </button>
                                            </form>
                                        </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="text-center">Sorry, no records found!</td>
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

@endsection

@section('script')
<script>
    $(document).ready(function () {
        $('#overheads-table').DataTable();
    });
</script>
@endsection
