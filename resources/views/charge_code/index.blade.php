@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@chargeCode_index --}}
@include('partials.mz-master-list', [
  'title' => 'Charge codes', 'sub' => 'Tenancy charges with VAT and refundable flags', 'icon' => 'mdi-cash-multiple',
  'newUrl' => route('charge-code.create'), 'noun' => 'charge code', 'heads' => ['Name', ['VAT %', 'n'], 'Refundable', 'Status'],
  'rows' => collect($chargeCode)->map(fn ($c) => [
      'cells' => [
          $c->name,
          [$c->if_vat ? $c->vat_percentage : '–', 'n'],
          $c->refundable ? 'Yes' : 'No',
          [(string) $c->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $c->name,
      'edit' => route('charge-code.edit', $c->id), 'delete' => route('charge-code.destroy', $c->id),
  ])->values()->all(),
  'empty' => 'No charge codes yet.',
])
@endsection
