@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Roles</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('role.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    @if($message = Session::get('error'))
                        <div class="alert alert-danger">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    <p class="card-description">
                        Total {{ $rol_count }} Roles
                    </p>

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Name</th>
                                    <th style="text-align:left;">Permissions</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($rol))
                                    @foreach($rol as $key => $role)
                                        @php
                                            $permMap = [
                                                'Admin'                => $role->is_admin,
                                                'Operations Manager'   => $role->is_operations_manager,
                                                'Operations Executive' => $role->is_operations_executive,
                                                'Marketing Manager'    => $role->is_marketing_manager,
                                                'Accounts'             => $role->is_accounts,
                                                'Sales'                => $role->is_sales,
                                                'Management'           => $role->is_management,
                                                'Production Manager'   => $role->is_production_manager,
                                            ];
                                            $activePerms = array_keys(array_filter($permMap));
                                        @endphp
                                        <tr id="{{ $role->id }}">
                                            <td>{{ 1 + $key }}</td>
                                            <td class="name">{{ $role->name }}</td>
                                            <td class="name" style="text-align:left;">
                                                @forelse($activePerms as $perm)
                                                    <span class="badge badge-success" style="margin:2px 2px 2px 0;">{{ $perm }}</span>
                                                @empty
                                                    <span class="badge badge-secondary">No Permissions</span>
                                                @endforelse
                                            </td>
                                            <td>
                                                <form action="{{ route('role.destroy', $role->id) }}" method="post">
                                                    <a class="btn btn-minier btn-warning btn-info btn-sm" href="{{ route('role.edit', $role->id) }}">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </a>
                                                    @csrf
                                                    @method('DELETE')
   <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                                    @if($role->users()->where('store_id', auth()->user()->store_id)->exists())
                                                        <span title="Cannot delete: This role is assigned to users." style="display: inline-block; cursor: not-allowed;">
                                                            <button type="button" class="btn btn-danger btn-sm" disabled style="pointer-events: none; opacity: 0.6;">
                                                                <i class="fa fa-trash"></i>
                                                            </button>
                                                        </span>
                                                    @else
                                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this role?')">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    @endif
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="4" class="text-center">Sorry, No Records found!</td>
                                    </tr>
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
    $(document).ready(function() {
        $('#value-table').DataTable();
    });
</script>
@endsection