@extends('admin::layouts.layout')
@section('content')
<div class="main-panel"><div class="content-wrapper">
  @include('admin::menus.primary._form', ['menu' => $menu])
</div></div>
@endsection
