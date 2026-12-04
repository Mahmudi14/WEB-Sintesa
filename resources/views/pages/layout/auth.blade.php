<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#061E29">

    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Masuk Admin') | SINTESA</title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo-sintesa.png') }}">

    <link rel="apple-touch-icon" href="{{ asset('images/logo-sintesa.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles

    @stack('styles')

</head>

<body class="sa-body">

    @yield('content')

    <x-ui.feedback />
    @livewireScriptConfig

    @stack('scripts')

</body>

</html>