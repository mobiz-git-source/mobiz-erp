@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - WmsController@vasDef_index --}}
@include('partials.mz-master-list', [
  'title' => 'VAS definitions', 'sub' => 'Value-added service recipes: what is consumed and what is produced, per location', 'icon' => 'mdi-package-variant-closed',
  'newUrl' => route('vas-definition.create'), 'newLabel' => 'New VAS definition', 'noun' => 'VAS definition',
  'heads' => ['Code', 'Name', 'Location', 'Activity', 'Status'],
  'rows' => $vasDefinitions->map(fn ($vd) => [
      'cells' => [
          ['<b>' . e($vd->code) . '</b>', '', true], $vd->name, $vd->locationStore->name ?? '–', $vd->activity->name ?? '–',
          [strtolower((string) $vd->status) === 'active' ? '<span class="pill ok">Active</span>' : '<span class="pill cancel">Inactive</span>', '', true],
      ],
      'name' => $vd->code,
      'view' => route('vas-definition.view', $vd->id), 'edit' => route('vas-definition.edit', $vd->id), 'delete' => route('vas-definition.delete', $vd->id),
  ])->values()->all(),
  'deleteMethod' => 'POST',
  'empty' => 'No VAS definitions yet.',
])
@endsection
