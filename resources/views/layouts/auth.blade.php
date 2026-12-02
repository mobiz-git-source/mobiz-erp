{{-- (2026-11-16) Shell for the signed-out pages (forgot / reset / confirm password, verify email).
     Same look as the login page. Replaces the starter-kit guest layout, which needed a Vite build. --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Mobiz ERP')</title>
  <link rel="icon" type="image/svg+xml" href="{{ url('admin/images/logo/mobiz-mark.svg') }}" />
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
  @include('partials.auth-style')
</head>
<body class="au-body">
  <main class="au-center">
    <div class="au-card">
      <a href="{{ url('/') }}" class="au-logo"><img src="{{ url('admin/images/logo/mobizerp.svg') }}" alt="MobizERP" style="width:180px;height:auto"></a>
      @yield('content')
    </div>
    <p class="au-foot">&copy; {{ date('Y') }} Mobiz ERP</p>
  </main>
  @include('partials.auth-eye')
</body>
</html>
