@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern; (2026-12-05) usage per class, goods / services, load the 45 Nice classes - JobSetupController@classes --}}
@php
  $kind = function ($n) { $n = \App\Http\Controllers\JobSetupController::classNo($n); if (!$n) return '';
      return $n >= 1 && $n <= 34 ? '<span style="font-size:.66rem;font-weight:700;padding:2px 7px;border-radius:6px;background:#eef0ff;color:#4338ca">Goods</span>'
           : ($n >= 35 && $n <= 45 ? '<span style="font-size:.66rem;font-weight:700;padding:2px 7px;border-radius:6px;background:#e6f6ef;color:#12805c">Services</span>' : ''); };
  $extra = $missing
      ? '<form method="POST" action="' . route('class-master.load-nice') . '" style="display:inline;margin:0" onsubmit="return confirm(\'Add the ' . $missing . ' missing Nice classes (1–45) with a short description? Existing classes are not changed.\')">'
        . csrf_field() . '<button type="submit" class="mz-hb"><i class="mdi mdi-database-import-outline"></i> Load Nice classes (' . $missing . ' missing)</button></form>'
      : '';
@endphp
@include('partials.mz-master-list', [
  'title' => 'Trademark classes', 'sub' => 'Nice classification: goods 1–34, services 35–45', 'icon' => 'mdi-format-list-numbered',
  'newUrl' => route('class-master.create'), 'noun' => 'class', 'newLabel' => 'New class',
  'extraRight' => $extra,
  'heads' => ['Class', 'Description', '', ['Trademarks', 'n'], ['Jobs', 'n']],
  'rows' => collect($classes)->map(fn ($c) => [
      'cells' => [
          ['<b>' . e($c->name) . '</b>', '', true],
          $c->description,
          [$kind($c->name), '', true],
          [(int) ($tm[$c->id] ?? 0) ?: '–', 'n'],
          [(int) ($jobs[$c->id] ?? 0) ?: '–', 'n'],
      ],
      'name' => $c->name,
      'edit' => route('class-master.edit', $c->id),
      'delete' => (($tm[$c->id] ?? 0) || ($jobs[$c->id] ?? 0)) ? null : route('class-master.destroy', $c->id),
  ])->values()->all(),
  'empty' => 'No classes yet. Click Load Nice classes to add the 45 standard classes.',
])
@endsection
