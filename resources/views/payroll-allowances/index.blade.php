@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@allowance_index --}}
@include('partials.mz-master-list', [
  'title' => 'Allowances & deductions', 'sub' => 'Pay components used in payroll', 'icon' => 'mdi-cash-plus',
  'newUrl' => route('allowance.create'), 'noun' => 'allowance', 'heads' => ['Name', 'GL', 'Type', 'Frequency', 'Leave salary', ['Pay %', 'n']],
  'rows' => collect($allowances)->map(fn ($a) => [
      'cells' => [
          $a->name,
          $a->accountHead->name ?? '–',
          $a->allowance_type,
          $a->frequency,
          $a->leave_salary_applicable,
          [$a->pay_percentage, 'n'],
      ],
      'name' => $a->name,
      'edit' => route('allowances.edit', $a->id), 'delete' => url('allowance/delete/' . $a->id),
  ])->values()->all(),
  'empty' => 'No allowances yet.',
])
@endsection
