@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit DMS type</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('type.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
           
                  
                        
                    
                    <div class="row">
                    <br>
                   </div>
                
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
          
        </div>

    <form action="{{ route('type.update', $type->id) }}" method="POST">
        @csrf
        @method('PUT')
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
       
                 <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Name</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder=" Name" name="name"  required="true"id="name" value="{{ $type->name }}"  />
                          </div>
                        </div>
                  </div>
                    <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Type</label>
                          <div class="col-sm-9">
                               <select class="form-control" name="type" id="type" required>
                                  <option value="">Select Type</option>
                                   <option value="Company" {{ $type->type == 'Company' ? 'selected' : '' }}>Company</option>
                                   <option value="Employee" {{ $type->type == 'Employee' ? 'selected' : '' }}>Employee</option>
                               </select>   
                        </div>
                        </div>
                      </div>

        <button type="submit" class="btn btn-primary">Update</button>
    </form>
</div>
@endsection
