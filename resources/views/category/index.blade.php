@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@category_index --}}
@include('partials.mz-master-list', [
  'title' => 'Categories', 'sub' => 'Product categories', 'icon' => 'mdi-shape-outline',
  'newUrl' => route('category.create'), 'noun' => 'category', 'heads' => ['Name', 'Status'],
  'rows' => collect($category)->map(fn ($c) => [
      'cells' => [
          $c->name,
          [(string) $c->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $c->name,
      'edit' => route('category.edit', $c->id), 'delete' => route('category.destroy', $c->id),
  ])->values()->all(),
  'empty' => 'No categorys yet.',
])
@endsection
