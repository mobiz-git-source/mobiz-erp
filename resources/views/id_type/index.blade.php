@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@idType_index --}}
@include('partials.mz-master-list', [
  'title' => 'ID types', 'sub' => 'Passport, Emirates ID … used on tenants and contacts', 'icon' => 'mdi-card-account-details-outline',
  'newUrl' => route('id-type.create'), 'noun' => 'ID type', 'heads' => ['Name', 'Status'],
  'rows' => collect($idTypes)->map(fn ($t) => [
      'cells' => [
          $t->name,
          [(string) $t->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $t->name,
      'edit' => route('id-type.edit', $t->id), 'delete' => route('id-type.destroy', $t->id),
  ])->values()->all(),
  'empty' => 'No ID types yet.',
])
@endsection
