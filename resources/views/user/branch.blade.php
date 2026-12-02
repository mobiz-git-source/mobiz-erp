@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>User Branch Link - {{ $user->name }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card skin-body">



<form action="{{ route('user.branch.store') }}" method="POST">

    @csrf
                            <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

    <input type="hidden" name="user_id" value="{{ $user->id }}">

    <div class="table-responsive">

        <table class="table table-bordered">

            <thead>
                <tr>
                    <th width="50">Select</th>
                    <th>Default</th>
                    <th>Branch Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                </tr>
            </thead>

            <tbody>

                @foreach($branches as $branch)

                <tr>

                    <td>
                        <input type="checkbox"
                               name="branch_id[]"
                               value="{{ $branch->id }}"

                               {{ in_array($branch->id,$selectedBranches) ? 'checked' : '' }}>
                    </td>
                      <td>
        <input type="radio"
               name="default_branch"
               value="{{ $branch->id }}"
               {{ isset($defaultBranch) && $defaultBranch == $branch->id ? 'checked' : '' }}>
    </td>

                    <td>{{ $branch->branch_name }}</td>
                    <td>{{ $branch->phone }}</td>
                    <td>{{ $branch->email }}</td>

                </tr>

                @endforeach

            </tbody>

        </table>

    </div>
<br>
    <button type="submit" class="btn btn-success">
        Save
    </button>

</form>

</div>
</div>

</div>
</div>

@endsection