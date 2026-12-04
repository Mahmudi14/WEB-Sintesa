<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#061E29">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Ringkasan') | Admin SINTESA</title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo-sintesa.png') }}">

    <link rel="apple-touch-icon" href="{{ asset('images/logo-sintesa.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles

    @stack('styles')
</head>

<body class="ad-body">

    <div class="ad-shell" x-data="adminLayout" x-bind:data-collapsed="collapsed ? 'true' : 'false'"
        x-bind:data-mobile-open="mobileOpen ? 'true' : 'false'" x-on:resize.window="updateViewport()"
        x-on:keydown.escape.window="if (mobileOpen) closeMobile()">

        {{-- Mobile Backdrop --}}
        <div class="ad-backdrop" x-cloak x-show="!desktop && mobileOpen" x-on:click="closeMobile()" aria-hidden="true">
        </div>

        {{-- Admin Sidebar --}}
        <x-admin.sidebar />

        {{-- Main Content --}}
        <div class="ad-main" x-bind:inert="!desktop && mobileOpen">

            <x-admin.navbar :title="View::yieldContent('title', 'Ringkasan')" />

            <main class="ad-content" id="admin-content">

                @yield('content')

            </main>

            <footer class="ad-footer">

                <span>
                    &copy; {{ now()->year }}
                    BPS Provinsi Sulawesi Barat
                </span>

                <span>SINTESA Administration</span>

            </footer>

        </div>

    </div>

    <x-ui.feedback />
    @livewireScriptConfig

    @stack('scripts')

</body>

</html>