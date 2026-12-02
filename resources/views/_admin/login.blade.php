<!DOCTYPE html>
<html lang="en">

<head>
  <!-- Required meta tags -->
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Mobiz Admin</title>
  <!-- plugins:css -->
  <link rel="stylesheet" href="{{url('admin-site/vendors/feather/feather.css')}}">
  <link rel="stylesheet" href="{{url('admin-site/vendors/ti-icons/css/themify-icons.css')}}">
  <link rel="stylesheet" href="{{url('admin-site/vendors/css/vendor.bundle.base.css')}}">
  <!-- endinject -->
  <!-- Plugin css for this page -->
  <!-- End plugin css for this page -->
  <!-- inject:css -->
  <link rel="stylesheet" href="{{url('admin-site/css/vertical-layout-light/style.css')}}">
  <!-- endinject -->
  <link rel="shortcut icon" href="{{url('admin-site/images/favicon.png')}}" />
</head>
<style>
  img {
  vertical-align: middle;
  border-style: none;
  padding: left;
  padding-left: -12px;
  /*margin-left: 98px;*/
}
</style>
<body>
  <div class="container-scroller">
    <div class="container-fluid page-body-wrapper full-page-wrapper">
      <div class="content-wrapper d-flex align-items-center auth px-0">
        <div class="row w-100 mx-0">
          <div class="col-lg-4 mx-auto">
            <div class="auth-form-light text-left py-5 px-4 px-sm-5">
              <div class="brand-logo" style="text-align:center;">
               <img src="{{url('/admin-site/images/logo/login.jpeg')}}" alt="logo">
              </div>
              <h4>Hello! let's get started</h4>
              <h6 class="font-weight-light">Sign in to continue.</h6>

              <form  class="pt-3" method="POST" action="{{ route('admin.login') }}">
            @csrf
                @if($errors->any())
                  <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="form-group">
                <input type="text" class="form-control form-control-lg" id="exampleInputEmail1" placeholder="Username" name="email" value="{{ old('email') }}">
                </div>
                <div class="form-group">
                  <input type="password" class="form-control form-control-lg" id="exampleInputPassword1" placeholder="Password" name="password">
                </div>
                <div class="mt-3">
                <button type="submit" class="btn btn-block btn-primary btn-lg font-weight-medium auth-form-btn">SIGN IN</button>
                  
                </div>
            
                
            
              </form>
            </div>
          </div>
        </div>
      </div>
      <!-- content-wrapper ends -->
    </div>
    <!-- page-body-wrapper ends -->
  </div>
  <!-- container-scroller -->
  <!-- plugins:js -->
  <script src="{{url('admin-site/vendors/js/vendor.bundle.base.js')}}"></script>
  <!-- endinject -->
  <!-- Plugin js for this page -->
  <!-- End plugin js for this page -->
  <!-- inject:js -->
  <script src="{{url('admin-site/js/off-canvas.js')}}"></script>
  <script src="{{url('admin-site/js/hoverable-collapse.js')}}"></script>
  <script src="{{url('admin-site/js/template.js')}}"></script>
  <script src="{{url('admin-site/js/settings.js')}}"></script>
  <script src="{{url('admin-site/js/todolist.js')}}"></script>
  <!-- endinject -->
</body>

</html>
