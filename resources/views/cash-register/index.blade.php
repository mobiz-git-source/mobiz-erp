@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@cashRegister_index --}}
@include('partials.mz-master-list', [
  'title' => 'Cash registers', 'sub' => 'POS counters and their receipt printer', 'icon' => 'mdi-cash-register',
  'newUrl' => route('cash-register.create'), 'noun' => 'cash register', 'heads' => ['Code', 'Description', 'Printer'],
  'rows' => collect($CashRegister)->map(fn ($r) => [
      'cells' => [
          $r->code,
          $r->description,
          $r->printer,
      ],
      'name' => $r->code,
      'edit' => route('cash-register.edit', $r->id), 'delete' => route('cash-register.destroy', $r->id),
  ])->values()->all(),
  'empty' => 'No cash registers yet.',
])
@endsection
