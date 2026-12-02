@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@supplierGroup_index --}}
@include('partials.mz-master-list', [
  'title' => 'Supplier groups', 'sub' => '', 'icon' => 'mdi-account-group-outline',
  'newUrl' => route('supplier-group.create'), 'noun' => 'supplier group', 'heads' => ['Name', 'Description'],
  'rows' => collect($supplierGroup)->map(fn ($g) => [
      'cells' => [
          $g->name,
          $g->w3review,
      ],
      'name' => $g->name,
      'edit' => route('supplier-group.edit', $g->id), 'extra' => [['url' => route('supplier-group.add-supplier', $g->id), 'icon' => 'mdi-account-multiple-plus-outline', 'title' => 'Suppliers in this group']],
  ])->values()->all(),
  'empty' => 'No supplier groups yet.',
])
@endsection
