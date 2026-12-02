@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@brand_index --}}
@include('partials.mz-master-list', [
  'title' => 'Brands', 'sub' => 'Product brands', 'icon' => 'mdi-tag-outline',
  'newUrl' => route('brand.create'), 'noun' => 'brand', 'heads' => ['Name', 'Status'],
  'rows' => collect($brand)->map(fn ($b) => [
      'cells' => [
          $b->name,
          [(string) $b->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $b->name,
      'edit' => route('brand.edit', $b->id), 'delete' => route('brand.destroy', $b->id),
  ])->values()->all(),
  'empty' => 'No brands yet.',
])
@endsection
