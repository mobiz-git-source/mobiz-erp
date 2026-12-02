@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales executives</h1><p>Monthly targets per sales executive</p></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{ $message }}</p>
                    </div>
                    @endif

                    <!-- Year Selection -->
                    <form action="{{ route('sales_executives.update') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label for="year">Select Year</label>
                            <select name="year" id="year" class="form-control" onchange="this.form.submit()">
                                @foreach($years as $year)
                                    <option value="{{ $year }}" {{ $year == $selectedYear ? 'selected' : '' }}>{{ $year }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Monthly Data for Each Sales Executive -->
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Executive</th>
                                        @foreach($months as $month)
                                            <th>{{ $month }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($salesExecutives as $executive)
                                    <tr>
                                        <td>{{ $executive->name }}</td>
                                        @foreach($months as $month)
                                        <td>
                                        Volume
                                            <input type="text" name="data[{{ $executive->id }}][{{ $month }}][volume]" 
                                                   value="{{ $monthlyData[$executive->id][$month]->volume ?? '' }}" 
                                                   class="form-control" style="width: 100px;">
<br>
                                                   Amount 
                                            <input type="text" name="data[{{ $executive->id }}][{{ $month }}][amount]" 
                                                   value="{{ $monthlyData[$executive->id][$month]->amount ?? '' }}" 
                                                   class="form-control" style="width: 100px; margin-top: 5px;">
                                        </td>
                                        @endforeach
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <button type="submit" class="btn btn-primary mt-3">Save</button>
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
        $('#value-table').DataTable({
            order: [[0, 'desc']]
        });
    });
</script>
@endsection
