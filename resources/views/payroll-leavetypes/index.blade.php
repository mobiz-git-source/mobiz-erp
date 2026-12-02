@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@leaveType_index --}}
@include('partials.mz-master-list', [
  'title' => 'Leave types', 'sub' => 'How much salary each leave day deducts', 'icon' => 'mdi-beach',
  'newUrl' => route('leave-type.create'), 'noun' => 'leave type', 'heads' => ['Name', ['Leave fraction', 'n']],
  'rows' => collect($leavetypes)->map(fn ($l) => [
      'cells' => [
          $l->name,
          [$l->leave_fraction, 'n'],
      ],
      'name' => $l->name,
      'edit' => route('leave-types.edit', $l->id), 'delete' => url('leave-type/delete/' . $l->id),
  ])->values()->all(),
  'empty' => 'No leave types yet.',
])
@endsection
