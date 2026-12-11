<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Internity') | Internity</title>

    <!-- Bootstrap 5.3 CSS (local copy in static/vendor) -->
    <link rel="stylesheet" href="{{ asset('static/vendor/bootstrap/css/bootstrap.min.css') }}">

    <!-- Bootstrap Icons (local copy in static/vendor) -->
    <link rel="stylesheet" href="{{ asset('static/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">

    <!-- Google Fonts: Inter (graceful fallback to system fonts when offline) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <!-- Custom CSS overriding Bootstrap -->
    <link rel="stylesheet" href="{{ asset('static/css/app.css') }}">
</head>
<body>

    <main>
        @yield('content')
    </main>

    <!-- Bootstrap 5.3 Bundle JS (local copy in static/vendor) -->
    <script src="{{ asset('static/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

    <!-- Vanilla ES6+ shared helpers -->
    <script type="module" src="{{ asset('static/js/app.js') }}"></script>

    @stack('scripts')
</body>
</html>
