<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SINTESA — Sistem Informasi Terpadu Statistik Sosial">
    <meta name="theme-color" content="#061E29">
    <title>@yield('title', 'Beranda') | SINTESA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-sintesa.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-sintesa.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>

<body class="sd-body" x-data="sidebar" x-on:resize.window.debounce.100ms="resize()"
    x-on:keydown.escape.window="mobileOpen = false" x-bind:data-collapsed="collapsed ? 'true' : 'false'"
    x-bind:data-mobile-open="mobileOpen ? 'true' : 'false'">
    <a class="sd-skip" href="#main-content">Langsung ke konten</a>
    <button type="button" class="sd-overlay" x-cloak x-show="mobileOpen" x-on:click="mobileOpen = false"
        aria-label="Tutup navigasi"></button>
    <x-sidebar />
    <div class="sd-shell">
        <x-navbar :title="$__env->yieldContent('title', 'Beranda')" />
        <main class="sd-main" id="main-content" tabindex="-1">

            <x-ui.alert />

            @yield('content')

        </main>
        <x-footer />
    </div>

    <x-ui.feedback />
    @livewireScriptConfig
    @stack('scripts')
</body>

</html>