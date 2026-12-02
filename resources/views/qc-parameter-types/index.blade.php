@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@qcParamType_index --}}
@include('partials.mz-master-list', [
  'title' => 'QC parameter types', 'sub' => '', 'icon' => 'mdi-clipboard-check-outline',
  'newUrl' => route('qc-parameter-types.create'), 'noun' => 'parameter type', 'heads' => ['Name'], 'deleteMethod' => 'POST',
  'rows' => collect($types)->map(fn ($t) => [
      'cells' => [
          $t->name,
      ],
      'name' => $t->name,
      'edit' => route('qc-parameter-types.edit', $t->id), 'delete' => route('qc-parameter-types.delete', $t->id),
  ])->values()->all(),
  'empty' => 'No parameter types yet.',
])
@endsection
