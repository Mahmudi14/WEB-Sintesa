<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SINTESA — Sistem Informasi Terpadu Statistik Sosial">
    <meta name="theme-color" content="#061E29">
    <title>@yield('title', 'Beranda') | SINTESA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>

<body class="sd-body"
    x-data="{ collapsed: false, mobileOpen: false, desktop: window.matchMedia('(min-width: 900px)').matches, toggle() { if (this.desktop) { this.collapsed = !this.collapsed; try { localStorage.setItem('sintesa-sidebar', String(this.collapsed)) } catch (_) {} } else { this.mobileOpen = !this.mobileOpen } } }"
    x-init="try { collapsed = localStorage.getItem('sintesa-sidebar') === 'true' } catch (_) {}"
    @resize.window.debounce.100ms="desktop = window.matchMedia('(min-width: 900px)').matches; if (desktop) mobileOpen = false"
    @keydown.escape.window="mobileOpen = false" :data-collapsed="collapsed ? 'true' : 'false'"
    :data-mobile-open="mobileOpen ? 'true' : 'false'">
    <a class="sd-skip" href="#main-content">Langsung ke konten</a>
    <button type="button" class="sd-overlay" x-cloak x-show="mobileOpen" @click="mobileOpen = false"
        aria-label="Tutup navigasi"></button>
    <x-sidebar />
    <div class="sd-shell">
        <x-navbar :title="$__env->yieldContent('title', 'Beranda')" />
        <main class="sd-main" id="main-content" tabindex="-1">
            @yield('content')
        </main>
        <x-footer />
    </div>
    @livewireScriptConfig
    @stack('scripts')
</body>

</html>