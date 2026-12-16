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
      <div class="mz-hero"><div><h1>Edit user</h1></div><div class="mz-right"></div></div>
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
                  <form class="form-sample"  action="{{ route('user.update',$user->id) }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                          @method('PUT')
                            <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div class="row">
                        
                    <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Name</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder="Name" name="name" value="{{$user->name}}"   />
                          </div>
                        </div>
                      </div> 
<div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">User Type</label>
        <div class="col-sm-9">
            @if(\App\Support\StoreApp::allowed())
            <select class="form-control form-control-lg" id="user_type" name="user_type">

                <option value="web"
                    {{ $user->user_type == 'web' ? 'selected' : '' }}>
                    Web User
                </option>

                <option value="app"
                    {{ $user->user_type == 'app' ? 'selected' : '' }}>
                    App User
                </option>

                <option value="both"
                    {{ $user->user_type == 'both' ? 'selected' : '' }}>
                    Both
                </option>

            </select>
            @else
            {{-- (2026-12-09) the company has no mobile app: web users only --}}
            <select class="form-control form-control-lg" id="user_type" name="user_type"><option value="web" selected>Web User</option></select>
            <small class="text-muted">The mobile app is not part of this company's plan.</small>
            @endif
        </div>
    </div>
</div>
                     <div class="col-md-12" id="webRoleDiv">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Role</label>
        <div class="col-sm-9">

            <select class="form-control form-control-lg" id="rol_id" name="rol_id">
                <option value="">Select Role</option>

                @foreach($rol as $role)
                    <option value="{{ $role->id }}"
                        {{ $role->id == $user->rol_id ? 'selected' : '' }}>
                        {{ $role->name }}
                    </option>
                @endforeach
            </select>

        </div>
    </div>
</div>

<div class="col-md-12" id="appRoleDiv">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label">App</label>
        <div class="col-sm-9" style="padding-top:8px;font-size:.85rem;color:#64748b">
            {{-- (2026-12-16) no app role: the app shows only the programs given on User access > App programs --}}
            The app shows only the programs given to this user on <b>User access &gt; App programs</b> (<a href="{{ route('user.access', ['user' => $user->id, 'tab' => 'app']) }}">open</a>).
            {{-- kept for app versions before 3.4.164, which still open a screen by it --}}
            <input type="hidden" name="app_rol_id" value="{{ $user->app_rol_id }}">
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
        <option value="{{ $warehous->id }}"
            {{ $user->production_store == $warehous->id ? 'selected' : '' }}>
            {{ $warehous->name }}
        </option>
    @endforeach
</select>
        </div>
    </div>
</div>

            @if(optional($storeSettings)->account_posting != 'No')
            <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Gl  </label>
                          <div class="col-sm-9">
       

                   <select class="form-control form-control-lg select2" id="gl_id" name="gl_id">
    {{-- NULL option --}}
    <option value="0" {{ empty($user->gl_id) || $user->gl_id == 0 ? 'selected' : '' }}>NULL</option>

    {{-- Account options --}}
    @foreach($accounts as $account)
        <option value="{{ $account->id }}" {{ $account->id == $user->gl_id ? 'selected' : '' }}>
            {{ $account->Code }} - {{ $account->name }}
        </option>
    @endforeach
</select>
                
                       </select>
                          </div>
                        </div>
                      </div>

                         <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Commission Type  </label>
                          <div class="col-sm-9">
       
<select class="form-control form-control-lg" id="commission_type" name="commission_type">
    <option value="N/A" {{ $user->commission_type == 'N/A' ? 'selected' : '' }}>N/A</option>
    <option value="Collection" {{ $user->commission_type == 'Collection' ? 'selected' : '' }}>Collection</option>
    <option value="Net Sales" {{ $user->commission_type == 'Net Sales' ? 'selected' : '' }}>Net Sales</option>
    <option value="Total Net Sales" {{ $user->commission_type == 'Total Net Sales' ? 'selected' : '' }}>Total Net Sales</option>
</select>
                
                       </select>
                          </div>
                        </div>
                      </div>

                      {{-- ✅ CONFIRMED (2026-08-02): per-user commission rate,
                           replacing the previous flat hardcoded 1% used for
                           everyone in SalescommissionController. Stored as a
                           decimal (0.0100 = 1%); displayed/entered as a
                           percentage for a sensible admin experience. --}}
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Commission Percentage</label>
                          <div class="col-sm-9">
                            <div class="input-group">
                              <input type="number"
                                     step="0.01"
                                     min="0"
                                     max="100"
                                     class="form-control"
                                     id="commission_percentage"
                                     name="commission_percentage"
                                     placeholder="e.g. 1"
                                     value="{{ old('commission_percentage', isset($user->commission_percentage) ? rtrim(rtrim(number_format($user->commission_percentage * 100, 4, '.', ''), '0'), '.') : '1') }}" />
                              <span class="input-group-text">%</span>
                            </div>
                          </div>
                        </div>
                      </div>
            @else
                      <input type="hidden" id="gl_id" name="gl_id" value="{{ $user->gl_id }}" />
                      <input type="hidden" id="commission_type" name="commission_type" value="{{ $user->commission_type }}" />
                      <input type="hidden" id="commission_percentage" name="commission_percentage" value="{{ isset($user->commission_percentage) ? rtrim(rtrim(number_format($user->commission_percentage * 100, 4, '.', ''), '0'), '.') : '1' }}" />
            @endif


                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">  User Name</label>
                          <div class="col-sm-9">
                            <input type="email" class="form-control" placeholder=" User Name" name="email" value="{{$user->email}}"   />
                          </div>
                        </div>
                      </div>
                      <!--<div class="col-md-12">-->
                      <!--  <div class="form-group row">-->
                      <!--    <label class="col-sm-2 col-form-label required"> Password</label>-->
                      <!--    <div class="col-sm-9">-->
                      <!--      <input id="password" type="text" class="form-control" name="password"  value="{{$user->password}}"  />-->
                      <!--    </div>-->
                      <!--  </div>-->
                      <!--</div>-->
                      <!--<div class="col-md-12">-->
                      <!--  <div class="form-group row">-->
                      <!--    <label class="col-sm-2 col-form-label required"> Confirm Password</label>-->
                      <!--    <div class="col-sm-9">-->
                      <!--      <input id="password" type="password" class="form-control" name="password_confirmation"  value="{{$user->password}}"  />-->
                      <!--    </div>-->
                      <!--  </div>-->
                      <!--</div>-->
             
          
     

                      </div>

                
                <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Submit<i class="fas fa-save"></i>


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

    const userType = document.getElementById('user_type');
    const webRoleDiv = document.getElementById('webRoleDiv');
    const appRoleDiv = document.getElementById('appRoleDiv');

    const rolDropdown = document.getElementById('rol_id');
    const storeDropdown = document.getElementById('storeDropdown');
    const productionStore = document.getElementById('production_store');

    function toggleFields() {

        let type = userType.value;

        // User Type Logic
        if(type === 'web') {
            webRoleDiv.style.display = 'block';
            appRoleDiv.style.display = 'none';
        }
        else if(type === 'app') {
            webRoleDiv.style.display = 'none';
            appRoleDiv.style.display = 'block';
        }
        else {
            webRoleDiv.style.display = 'block';
            appRoleDiv.style.display = 'block';
        }

        // Production Store Logic
        const selectedRol = parseInt(rolDropdown.value);

        if (selectedRol === 6 || productionStore.value !== '') {
            storeDropdown.style.display = 'block';
        } else {
            storeDropdown.style.display = 'none';
        }
    }

    toggleFields();

    userType.addEventListener('change', toggleFields);
    rolDropdown.addEventListener('change', toggleFields);
});
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
     $(document).ready(function () {
    // Initialize Select2 for existing product dropdowns
    $('.select2').select2({
        placeholder: '-- Select  --',
        allowClear: true
    }); 
     }); 
     </script>
@endsection
