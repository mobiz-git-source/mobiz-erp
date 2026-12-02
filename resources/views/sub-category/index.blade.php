@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@subCategory_index --}}
@include('partials.mz-master-list', [
  'title' => 'Sub-categories', 'sub' => 'Product sub-categories under a category', 'icon' => 'mdi-shape-plus-outline',
  'newUrl' => route('sub-category.create'), 'noun' => 'sub-category', 'heads' => ['Name', 'Category', 'Status'],
  'rows' => collect($subCategory)->map(fn ($s) => [
      'cells' => [
          $s->name,
          collect($s->category)->pluck('name')->implode(', '),
          [(string) $s->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $s->name,
      'edit' => route('sub-category.edit', $s->id), 'delete' => route('sub-category.destroy', $s->id),
  ])->values()->all(),
  'empty' => 'No sub-categorys yet.',
])
@endsection
