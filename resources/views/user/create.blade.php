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
  .card-body {
    position: relative;
  }
  .backicon {
    position: absolute;
    top: 15px;
    right: 20px;
    font-size: 22px;
    color: #333;
    z-index: 2;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New User</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <a href="{{ route('user.index') }}" class="backicon"><i class="mdi mdi-backburger"></i></a>
                        
                    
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
                  <form class="form-sample"  action="{{ route('user.store') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                    <div class="row">
                          <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Name</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder="Name" name="name" required="true"  value="{{old('name')}}"  />
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">User Type</label>
        <div class="col-sm-9">
            @if(\App\Support\StoreApp::allowed())
            <select class="form-control form-control-lg" id="user_type" name="user_type">
                <option value="web">Web User</option>
                <option value="app">App User</option>
                <option value="both">Both</option>
            </select>
            @else
            {{-- (2026-12-09) the company has no mobile app: web users only --}}
            <select class="form-control form-control-lg" id="user_type" name="user_type"><option value="web" selected>Web User</option></select>
            <small class="text-muted">The mobile app is not part of this company's plan.</small>
            @endif
        </div>
    </div>
</div>
                    <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Role</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" id="rol_id" name="rol_id">
                @foreach($rol as $role)
                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
<div class="col-md-12" id="appRoleDiv" style="display:none;">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label">App Role</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" id="app_rol_id" name="app_rol_id">
                <option value="">Select App Role</option>

                @foreach($appRoles as $appRole)
                    <option value="{{ $appRole->id }}">
                        {{ $appRole->name }}
                    </option>
                @endforeach

            </select>
        </div>
    </div>
</div>
                      <div class="col-md-12" id="storeDropdown" style="display: none;">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Location</label>
        <div class="col-sm-9">
            <select class="form-control form-control-lg" id="production_store" name="production_store">
                <option value="">Select Store</option>
                @foreach($warehouse as $warehous)
                    <option value="{{ $warehous->id }}">{{ $warehous->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
                      
                      <!-- <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Department </label>
                          <div class="col-sm-9">
                        <select class="form-control form-control-lg" id="department_id" name="department_id">
                          @foreach($department as $depart)
                      <option value="{{$depart->id}}">{{$depart->name}}</option>
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Designation </label>
                          <div class="col-sm-9">
                        <select class="form-control form-control-lg" id="designation_id" name="designation_id">
                          @foreach($designation as $desi)
                      <option value="{{$desi->id}}">{{$desi->name}}</option>
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div> -->

                      <input type="hidden" id="gl_id" name="gl_id" value="0" />

                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> User Name</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder="User name" name="email" id="email" required="true" value="{{old('email')}}" autocomplete="new-password"  />
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Password</label>
                          <div class="col-sm-9">
                            <input id="password" type="text" class="form-control" name="password"  required="true"  />
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Confirm Password</label>
                          <div class="col-sm-9">
                            <input id="password" type="text" class="form-control" name="password_confirmation" required="true"/>
                          </div>
                        </div>
                      </div>
   
                      </div>

                      @if($store->no_of_users>$user_count)
                <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Submit<i class="fas fa-save"></i>


</button>
                    </div>
                    @else
                    <div class="col-md-6">
                                 <h4 class="card-title">User's Allready Exceeded</h4>
                        </div>
                    @endif
                    
                    
                    
                  </form>
                </div>
              </div>
            </div>
          </div>
            </div>
               
@endsection
@section('script')
<script>
$( document ).ready(function() {
    $('input').attr('autocomplete','off');
});
</script>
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
<script>
document.addEventListener('DOMContentLoaded', function () {

    const userType = document.getElementById('user_type');
    const webRoleDiv = document.getElementById('rol_id').closest('.col-md-12');
    const appRoleDiv = document.getElementById('appRoleDiv');

    function toggleRoles() {

        let type = userType.value;

        if(type === 'web') {
            webRoleDiv.style.display = 'block';
            appRoleDiv.style.display = 'none';
        }
        else if(type === 'app') {
            webRoleDiv.style.display = 'none';
            appRoleDiv.style.display = 'block';
        }
        else if(type === 'both') {
            webRoleDiv.style.display = 'block';
            appRoleDiv.style.display = 'block';
        }
    }

    userType.addEventListener('change', toggleRoles);

    toggleRoles();
});
</script>
@endsection