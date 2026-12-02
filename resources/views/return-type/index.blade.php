@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@returnType_index --}}
@include('partials.mz-master-list', [
  'title' => 'Return types', 'sub' => 'Reasons a sale is returned and whether it goes back to van stock', 'icon' => 'mdi-keyboard-return',
  'newUrl' => route('return-type.create'), 'noun' => 'return type', 'heads' => ['Name', 'Add to stock', 'Type', 'Status'],
  'rows' => collect($return_type)->map(fn ($r) => [
      'cells' => [
          $r->name,
          $r->add_to_stock,
          $r->type,
          [(string) $r->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $r->name,
      'edit' => route('return-type.edit', $r->id), 'delete' => route('return-type.destroy', $r->id),
  ])->values()->all(),
  'empty' => 'No return types yet.',
])
@endsection
