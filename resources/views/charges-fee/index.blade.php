@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@chargesFee_index --}}
@include('partials.mz-master-list', [
  'title' => 'Charges & fees', 'sub' => '', 'icon' => 'mdi-cash-register',
  'newUrl' => route('charges.create'), 'noun' => 'charge', 'heads' => ['Name'],
  'rows' => collect($charges)->map(fn ($c) => [
      'cells' => [
          $c->charges_name,
      ],
      'name' => $c->charges_name,
      'edit' => route('charges.edit', $c->id), 'delete' => url('charges/delete/' . $c->id),
  ])->values()->all(),
  'empty' => 'No charges yet.',
])
@endsection
