@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@docType_index --}}
@include('partials.mz-master-list', [
  'title' => 'Document types', 'sub' => '', 'icon' => 'mdi-file-document-outline',
  'newUrl' => route('doc-type.create'), 'noun' => 'document type', 'heads' => ['Name', 'Status'],
  'rows' => collect($docTypes)->map(fn ($t) => [
      'cells' => [
          $t->name,
          [(string) $t->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $t->name,
      'edit' => route('doc-type.edit', $t->id), 'delete' => route('doc-type.destroy', $t->id),
  ])->values()->all(),
  'empty' => 'No document types yet.',
])
@endsection
