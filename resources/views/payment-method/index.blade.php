@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@payMethod_index --}}
@include('partials.mz-master-list', [
  'title' => 'Payment methods', 'sub' => 'POS payment methods', 'icon' => 'mdi-credit-card-outline',
  'newUrl' => route('payment-method.create'), 'noun' => 'payment method', 'heads' => ['Name', 'Type'],
  'rows' => collect($paymentMethods)->map(fn ($m) => [
      'cells' => [
          $m->name,
          ucfirst($m->type),
      ],
      'name' => $m->name,
      'edit' => route('payment-method.edit', $m->id), 'delete' => route('payment-method.destroy', $m->id),
  ])->values()->all(),
  'empty' => 'No payment methods yet.',
])
@endsection
