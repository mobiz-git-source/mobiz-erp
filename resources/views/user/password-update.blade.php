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
      <div class="mz-hero"><div><h1>Update Password</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('user.index')])</div></div>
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
                  <form class="form-sample"  action="{{ route('user.password-update') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                          <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div class="row">
                    
                    <input type="hidden" class="form-control"name="id" value="{{$user->id}}"   />
                    <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Password</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder="Password" name="password" required  />
                          </div>
                        </div>
                      </div>

                   
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">  Confirm Password</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder=" Confirm Password" name="password_confirmation" required   />
                          </div>
                        </div>
                      </div>
                    
     

                      </div>

                
                <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Update Password<i class="fas fa-save"></i>


</button>
                    </div>
                    
                    
                    
                  </form>
                </div>
              </div>
            </div>
          </div>
            </div>
               
@endsection
@section('script')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const rolDropdown = document.getElementById('rol_id');
        const storeDropdown = document.getElementById('storeDropdown');

        rolDropdown.addEventListener('change', function () {
            const selectedRol = parseInt(this.value, 10); // Get selected role ID
            if (selectedRol === 6) {
                storeDropdown.style.display = 'block'; // Show the store dropdown
            } else {
                storeDropdown.style.display = 'none'; // Hide the store dropdown
            }
        });
    });
</script>
@endsection