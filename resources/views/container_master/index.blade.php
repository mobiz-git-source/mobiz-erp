@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - WmsController@containerType_index --}}
@include('partials.mz-master-list', [
  'title' => 'Container types', 'sub' => 'Used on ASNs, job orders and freight shipments', 'icon' => 'mdi-cube-outline',
  'newUrl' => route('container_master.create'), 'noun' => 'container type', 'heads' => ['Name'],
  'rows' => $containers->map(fn ($c) => [
      'cells' => [$c->name], 'name' => $c->name,
      'edit' => route('container_master.edit', $c->id), 'delete' => route('container_master.destroy', $c->id),
  ])->values()->all(),
  'empty' => 'No container types yet.',
])
@endsection
