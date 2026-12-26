<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GMET | Office dashboard</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/gmet-logo.jpg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('office.css') }}">
    <script defer src="{{ asset('vendor/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
    <script defer src="{{ asset('office.js') }}"></script>
</head>

<body>
    @yield('body')
</body>
</html>
