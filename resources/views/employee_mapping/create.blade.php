@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Link employee</h1></div><div class="mz-right mz-hero-acts"></div></div>
      <div class="skin-plain">
   

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @elseif(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
      <div class="row">

            <div class="col-md-6">
          
      </div>
 <div class="col-md-6 heading">
                             <a href="{{ route('employee-mapping.index') }}" class="backicon"><i class="mdi mdi-backburger"></i></a>
                        </div>
</div>
    <form action="{{ route('employee-mapping.store') }}" method="POST">
        @csrf

        <div class="form-group mb-3">
            <label for="employee_id">Select Employee</label>
            <select class="form-control" name="employee_id" required>
                <option value="">-- Select Employee --</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                @endforeach
            </select>
        </div>

        <table class="table table-bordered" id="mapping-table">
            <thead>
                <tr>
                    <th>Machine</th>
                    <th>Machine Employee ID</th>
                    <th><button type="button" id="add-row" class="btn btn-sm btn-success">+</button></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <select name="mapping[0][machine_master_id]" class="form-control" required>
                            <option value="">-- Select Machine --</option>
                            @foreach($machines as $machine)
                                <option value="{{ $machine->id }}">{{ $machine->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <input type="text" name="mapping[0][machine_employee_id]" class="form-control" required>
                    </td>
                    <td><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
                </tr>
            </tbody>
        </table>

        <button type="submit" class="btn btn-primary">Save Mapping</button>
    </form>
</div>
    </div>
  </div>
</div>

<script>
    let rowIdx = 1;

    document.getElementById('add-row').addEventListener('click', function () {
        const row = `
            <tr>
                <td>
                    <select name="mapping[${rowIdx}][machine_master_id]" class="form-control" required>
                        <option value="">-- Select Machine --</option>
                        @foreach($machines as $machine)
                            <option value="{{ $machine->id }}">{{ $machine->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="text" name="mapping[${rowIdx}][machine_employee_id]" class="form-control" required>
                </td>
                <td><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
            </tr>`;
        document.querySelector('#mapping-table tbody').insertAdjacentHTML('beforeend', row);
        rowIdx++;
    });

    document.addEventListener('click', function (e) {
        if (e.target && e.target.classList.contains('remove-row')) {
            e.target.closest('tr').remove();
        }
    });
</script>
               
@endsection
@section('script')

@endsection